<?php

const REPLAY_FORMAT_VERSION = 2;
const REPLAY_FORMAT_FILENAME = "replayFormat.json";
const REPLAY_LOG_FILENAME = "replayLog.txt";
const REPLAY_LOG_INDEX_FILENAME = "replayLogIndex.txt";
const REPLAY_LOG_TAIL_BYTES = 131072;

function ReplaySessionUserId(): string
{
  return (string)($_SESSION["useruid"] ?? "");
}

function IsValidReplayUserId(string $userId): bool
{
  return $userId !== ""
    && $userId[0] !== "."
    && strpbrk($userId, "/\\") === false
    && preg_match('/[\x00-\x1F\x7F]/', $userId) !== 1
    && !in_array($userId, ["-", "Player 1", "Player 2", "Practice Dummy"], true);
}

function ParsePositiveReplayNumber($rawReplayNumber): ?int
{
  if (
    !(is_int($rawReplayNumber) || (is_string($rawReplayNumber) && ctype_digit($rawReplayNumber))) ||
    (int)$rawReplayNumber < 1
  ) return null;

  return (int)$rawReplayNumber;
}

function UserReplayPath(string $userId, int $replayNumber, bool $trailingSlash = true): string
{
  $path = "../Replays/$userId/$replayNumber";
  return $trailingSlash ? $path . "/" : $path;
}

function SharedReplayMetadata(string $token): ?array
{
  if (strlen($token) !== 64 || !ctype_xdigit($token)) return null;
  $tokenData = json_decode((string)@file_get_contents("../Replays/shared/$token.json"), true);
  if (!is_array($tokenData)) return null;
  $userId = (string)($tokenData["userId"] ?? "");
  $replayNumber = ParsePositiveReplayNumber($tokenData["replayNumber"] ?? null);
  if (!IsValidReplayUserId($userId) || $replayNumber === null) return null;
  $metadata = json_decode((string)@file_get_contents(UserReplayPath($userId, $replayNumber) . "replayMetadata.json"), true);
  return is_array($metadata) ? $metadata : null;
}

function ReplayStateFilename(string $directory, int $pointer): string
{
  return rtrim($directory, "/\\") . "/replayState_$pointer.txt.gz";
}

function ReplayStepHistoryFilename(string $directory): string
{
  return rtrim($directory, "/\\") . "/replayStepHistory.json";
}

function ReadReplayStepHistory(string $directory): array
{
  $filename = ReplayStepHistoryFilename($directory);
  if (!file_exists($filename)) return [];
  $history = json_decode((string)@file_get_contents($filename), true);
  return is_array($history) ? $history : [];
}

function RecordReplayStep(string $directory, int $pointer, int $previousPointer): void
{
  $history = ReadReplayStepHistory($directory);
  $history[(string)$pointer] = $previousPointer;
  file_put_contents(ReplayStepHistoryFilename($directory), json_encode($history), LOCK_EX);
}

function ReplayCommandCount(string $commandFilename): int
{
  if (!file_exists($commandFilename)) return 0;
  $commands = file_get_contents($commandFilename);
  if (!is_string($commands)) return 0;
  return substr_count($commands, "\n") + ($commands !== "" && $commands[-1] !== "\n" ? 1 : 0);
}

function SaveReplayStateSnapshot(string $gameDirectory, ?string $gamestate = null, ?int $pointer = null): ?int
{
  $gameDirectory = rtrim($gameDirectory, "/\\") . "/";
  $pointer ??= ReplayCommandCount($gameDirectory . "commandfile.txt");
  if ($pointer < 1) return null;

  if ($gamestate === null) {
    $gamestate = $GLOBALS["lastWrittenGamestate"] ?? null;
  }
  if (!is_string($gamestate)) {
    $gamestate = @file_get_contents($gameDirectory . "gamestate.txt");
  }
  if (!is_string($gamestate)) return null;

  $compressed = gzencode($gamestate, 3);
  if ($compressed === false) return null;

  return file_put_contents(
    ReplayStateFilename($gameDirectory, $pointer),
    $compressed,
    LOCK_EX
  ) === false ? null : $pointer;
}

function ClearReplayHistory(string $gameDirectory): void
{
  $gameDirectory = rtrim($gameDirectory, "/\\") . "/";
  @unlink($gameDirectory . "commandfile.txt");
  @unlink($gameDirectory . REPLAY_LOG_FILENAME);
  @unlink($gameDirectory . REPLAY_LOG_INDEX_FILENAME);
  foreach (ReplayStatePointers($gameDirectory) as $pointer) @unlink(ReplayStateFilename($gameDirectory, $pointer));
  foreach (glob($gameDirectory . "turn_*-*_Gamestate.txt") ?: [] as $filename) @unlink($filename);
}

function ReplayStatePointers(string $directory): array
{
  $pointers = [];
  foreach (glob(rtrim($directory, "/\\") . "/replayState_*.txt.gz") ?: [] as $filename) {
    if (preg_match('/replayState_(\d+)\.txt\.gz$/', basename($filename), $matches)) {
      $pointers[] = (int)$matches[1];
    }
  }
  sort($pointers, SORT_NUMERIC);
  return array_values(array_unique($pointers));
}

function WriteReplayFormat(string $gameDirectory, string $replayDirectory): bool
{
  $gameDirectory = rtrim($gameDirectory, "/\\") . "/";
  $replayDirectory = rtrim($replayDirectory, "/\\") . "/";
  $pointers = ReplayStatePointers($gameDirectory);
  if (count($pointers) === 0) return false;

  $states = [];
  foreach ($pointers as $pointer) {
    $source = ReplayStateFilename($gameDirectory, $pointer);
    $destination = ReplayStateFilename($replayDirectory, $pointer);
    $compressed = @file_get_contents($source);
    $gamestate = is_string($compressed) ? @gzdecode($compressed) : false;
    if (!is_string($gamestate) || @copy($source, $destination) === false) return false;
    $states[(string)$pointer] = hash("sha256", $gamestate);
  }

  $turnStates = [];
  foreach (glob($gameDirectory . "turn_*-*_Gamestate.txt") ?: [] as $source) {
    $basename = basename($source);
    if (!preg_match('/^turn_[12]-\d+_Gamestate\.txt$/', $basename)) continue;
    $gamestate = @file_get_contents($source);
    if (!is_string($gamestate) || @copy($source, $replayDirectory . $basename) === false) return false;
    $turnStates[$basename] = hash("sha256", $gamestate);
  }

  $commandFile = @file_get_contents($replayDirectory . "commandfile.txt");
  $initialState = @file_get_contents($replayDirectory . "origGamestate.txt");
  if (!is_string($commandFile) || !is_string($initialState)) return false;

  $format = [
    "version" => REPLAY_FORMAT_VERSION,
    "storage" => "state-snapshots",
    "steps" => $pointers,
    "stateHashes" => $states,
    "turnStateHashes" => $turnStates,
    "commandHash" => hash("sha256", $commandFile),
    "initialStateHash" => hash("sha256", $initialState)
  ];

  $replayLog = BuildReplayLog($gameDirectory, $pointers);
  if ($replayLog !== null && file_put_contents($replayDirectory . REPLAY_LOG_FILENAME, $replayLog["content"], LOCK_EX) !== false) {
    $format["logOffsets"] = (object)$replayLog["offsets"];
    $format["logHash"] = hash("sha256", $replayLog["content"]);
  }

  return file_put_contents(
    $replayDirectory . REPLAY_FORMAT_FILENAME,
    json_encode($format, JSON_UNESCAPED_SLASHES),
    LOCK_EX
  ) !== false;
}

function ReadReplayFormat(string $directory): ?array
{
  $filename = rtrim($directory, "/\\") . "/" . REPLAY_FORMAT_FILENAME;
  if (!file_exists($filename)) return null;
  $format = json_decode((string)file_get_contents($filename), true);
  if (!is_array($format) || ($format["version"] ?? null) !== REPLAY_FORMAT_VERSION) return null;
  if (($format["storage"] ?? "") !== "state-snapshots" || !is_array($format["steps"] ?? null)) return null;
  return $format;
}

function ValidateReplayStateFiles(string $directory): bool
{
  $format = ReadReplayFormat($directory);
  if ($format === null || count($format["steps"]) === 0) return false;

  $directory = rtrim($directory, "/\\") . "/";
  $commandFile = @file_get_contents($directory . "commandfile.txt");
  $initialState = @file_get_contents($directory . "origGamestate.txt");
  if (
    !is_string($commandFile) ||
    !is_string($initialState) ||
    !is_string($format["commandHash"] ?? null) ||
    !is_string($format["initialStateHash"] ?? null) ||
    !hash_equals($format["commandHash"], hash("sha256", $commandFile)) ||
    !hash_equals($format["initialStateHash"], hash("sha256", $initialState))
  ) return false;

  foreach ($format["steps"] as $rawPointer) {
    if (!is_int($rawPointer) && !ctype_digit((string)$rawPointer)) return false;
    $pointer = (int)$rawPointer;
    $compressed = @file_get_contents(ReplayStateFilename($directory, $pointer));
    $gamestate = is_string($compressed) ? @gzdecode($compressed) : false;
    $expectedHash = $format["stateHashes"][(string)$pointer] ?? null;
    if (!is_string($gamestate) || !is_string($expectedHash) || !hash_equals($expectedHash, hash("sha256", $gamestate))) {
      return false;
    }
  }
  if (!is_array($format["turnStateHashes"] ?? null)) return false;
  foreach ($format["turnStateHashes"] as $basename => $expectedHash) {
    if (
      !is_string($basename) ||
      !preg_match('/^turn_[12]-\d+_Gamestate\.txt$/', $basename) ||
      !is_string($expectedHash)
    ) return false;
    $gamestate = @file_get_contents($directory . $basename);
    if (!is_string($gamestate) || !hash_equals($expectedHash, hash("sha256", $gamestate))) return false;
  }
  return true;
}

function CopyReplayStateFiles(string $sourceDirectory, string $destinationDirectory): bool
{
  if (!ValidateReplayStateFiles($sourceDirectory)) return false;
  $format = ReadReplayFormat($sourceDirectory);
  if ($format === null) return false;

  $destinationDirectory = rtrim($destinationDirectory, "/\\") . "/";
  foreach ($format["steps"] as $rawPointer) {
    $pointer = (int)$rawPointer;
    if (!@copy(
      ReplayStateFilename($sourceDirectory, $pointer),
      ReplayStateFilename($destinationDirectory, $pointer)
    )) return false;
  }
  foreach ($format["turnStateHashes"] as $basename => $_expectedHash) {
    if (!@copy(
      rtrim($sourceDirectory, "/\\") . "/" . $basename,
      $destinationDirectory . $basename
    )) return false;
  }
  $replayLog = @file_get_contents(rtrim($sourceDirectory, "/\\") . "/" . REPLAY_LOG_FILENAME);
  if (is_string($replayLog) && is_string($format["logHash"] ?? null) && hash_equals($format["logHash"], hash("sha256", $replayLog))) {
    @file_put_contents($destinationDirectory . REPLAY_LOG_FILENAME, $replayLog, LOCK_EX);
  }
  return @copy(
    rtrim($sourceDirectory, "/\\") . "/" . REPLAY_FORMAT_FILENAME,
    $destinationDirectory . REPLAY_FORMAT_FILENAME
  );
}

function NextReplayStatePointer(string $directory, int $currentPointer): ?int
{
  $format = ReadReplayFormat($directory);
  if ($format === null) return null;
  foreach ($format["steps"] as $rawPointer) {
    $pointer = (int)$rawPointer;
    if ($pointer > $currentPointer) return $pointer;
  }
  return null;
}

function ReadReplayStateSnapshot(string $directory, int $pointer): ?string
{
  $format = ReadReplayFormat($directory);
  if ($format === null) return null;
  $expectedHash = $format["stateHashes"][(string)$pointer] ?? null;
  if (!is_string($expectedHash)) return null;

  $compressed = @file_get_contents(ReplayStateFilename($directory, $pointer));
  $gamestate = is_string($compressed) ? @gzdecode($compressed) : false;
  if (!is_string($gamestate) || !hash_equals($expectedHash, hash("sha256", $gamestate))) return null;
  return $gamestate;
}

function ReadReplayTurnSnapshot(string $directory, int $player, int $turn): ?string
{
  if (!in_array($player, [1, 2], true) || $turn < 0) return null;
  $format = ReadReplayFormat($directory);
  if ($format === null) return null;
  $basename = "turn_$player-$turn" . "_Gamestate.txt";
  $expectedHash = $format["turnStateHashes"][$basename] ?? null;
  if (!is_string($expectedHash)) return null;
  $gamestate = @file_get_contents(rtrim($directory, "/\\") . "/" . $basename);
  if (!is_string($gamestate) || !hash_equals($expectedHash, hash("sha256", $gamestate))) return null;
  return $gamestate;
}

function ReadReplayInitialStateSnapshot(string $directory): ?string
{
  $format = ReadReplayFormat($directory);
  $expectedHash = $format["initialStateHash"] ?? null;
  if (!is_string($expectedHash)) return null;
  $gamestate = @file_get_contents(rtrim($directory, "/\\") . "/replayStartGamestate.txt");
  if (!is_string($gamestate) || !hash_equals($expectedHash, hash("sha256", $gamestate))) return null;
  return $gamestate;
}

// The live gamelog is trimmed every turn, so replays keep their own
// append-only copy of the lines each input wrote, indexed by step.
function AppendReplayLog(string $gameDirectory, string $lines): void
{
  if ($lines === "") return;
  @file_put_contents(rtrim($gameDirectory, "/\\") . "/" . REPLAY_LOG_FILENAME, $lines, FILE_APPEND | LOCK_EX);
}

function RecordReplayLogPosition(string $gameDirectory, string $key): void
{
  $gameDirectory = rtrim($gameDirectory, "/\\") . "/";
  clearstatcache(true, $gameDirectory . REPLAY_LOG_FILENAME);
  $size = (int)@filesize($gameDirectory . REPLAY_LOG_FILENAME);
  @file_put_contents($gameDirectory . REPLAY_LOG_INDEX_FILENAME, "$key $size\n", FILE_APPEND | LOCK_EX);
}

function BuildReplayLog(string $gameDirectory, array $pointers): ?array
{
  $gameDirectory = rtrim($gameDirectory, "/\\") . "/";
  $index = @file($gameDirectory . REPLAY_LOG_INDEX_FILENAME, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
  if (!is_array($index)) return null;

  // A rematch reuses the game directory, so start from the latest game.
  $start = 0;
  $positions = [];
  foreach ($index as $entry) {
    [$key, $size] = array_pad(explode(" ", trim($entry), 2), 2, "");
    if (!ctype_digit($size)) continue;
    if ($key === "start") $start = (int)$size;
    elseif (ctype_digit($key)) $positions[(int)$key] = (int)$size;
  }

  $offsets = [];
  $end = 0;
  foreach ($pointers as $pointer) {
    if (!isset($positions[$pointer])) continue;
    $offset = max(0, $positions[$pointer] - $start);
    $offsets[(string)$pointer] = $offset;
    $end = max($end, $offset);
  }
  if (count($offsets) === 0) return null;

  $content = $end > 0 ? @file_get_contents($gameDirectory . REPLAY_LOG_FILENAME, false, null, $start, $end) : "";
  if (!is_string($content) || strlen($content) !== $end) return null;
  return ["content" => $content, "offsets" => $offsets];
}

function WriteReplayGameLog(string $directory, int $pointer): void
{
  $directory = rtrim($directory, "/\\") . "/";
  $format = ReadReplayFormat($directory);
  $offsets = $format["logOffsets"] ?? null;
  if (!is_array($offsets) || !file_exists($directory . REPLAY_LOG_FILENAME)) return;

  $end = 0;
  foreach ($offsets as $step => $offset) {
    if ((int)$step <= $pointer) $end = max($end, (int)$offset);
  }
  $start = max(0, $end - REPLAY_LOG_TAIL_BYTES);
  $log = $end > $start ? @file_get_contents($directory . REPLAY_LOG_FILENAME, false, null, $start, $end - $start) : "";
  if (!is_string($log)) return;
  if ($start > 0 && ($newline = strpos($log, "\n")) !== false) $log = substr($log, $newline + 1);
  file_put_contents($directory . "gamelog.txt", $log, LOCK_EX);
}

function IsReplayControlMode($mode): bool
{
  return in_array(intval($mode), [99, 10018, 10023], true);
}

function NextReplayCommand(array $commands, int $currentPointer): array
{
  $pointer = $currentPointer + 1;
  $params = explode(" ", $commands[$pointer] ?? "");
  while (($params[1] ?? "") === "StartTurn" && $pointer < count($commands) - 1) {
    ++$pointer;
    $params = explode(" ", $commands[$pointer] ?? "");
  }

  return [$pointer, $params];
}

function ReplayUndoHasRecordedResponse(array $commands, int $pointer): bool
{
  $responseModes = [100016, 100017, 100018, 100019, 100022];
  $commandsCount = count($commands);

  for ($i = $pointer + 1; $i < $commandsCount; ++$i) {
    $params = explode(" ", $commands[$i]);
    $mode = $params[1] ?? "";
    if ($mode === "StartTurn") return false;
    $numericMode = intval($mode);
    if (in_array($numericMode, $responseModes, true)) return true;
    if ($numericMode === 10000 || $numericMode === 10003) return false;
  }

  return false;
}

function ShouldProcessReplayUndo(
  bool $isReplay,
  bool $isReplayAdvance,
  bool $hasRecordedResponse = false
): bool
{
  return !$isReplay || ($isReplayAdvance && !$hasRecordedResponse);
}

const REPLAY_ARCHIVE_VERSION = 1;
const REPLAY_ARCHIVE_MANIFEST_FILENAME = "talisharReplay.json";
// Private to the owner's saves list; not part of the replay itself.
const REPLAY_ARCHIVE_PRIVATE_METADATA = ["note", "favorite"];

// Each gamestate carries both players' auth keys on lines of their own. The
// shared-replay loader finds them the same way.
function StripReplayAuthKeys(string $gamestate): string
{
  return (string)preg_replace('/^[0-9a-fA-F]{64}(?=\r?$)/m', '', $gamestate);
}

// Only files that make up the replay go into a download, never whatever else
// may be sitting in the directory. Gamestates go in with their auth keys
// stripped, so the format file's hashes are recomputed to match.
function BuildReplayArchive(string $replayDirectory, string $archivePath): bool
{
  $replayDirectory = rtrim($replayDirectory, "/\\") . "/";
  $commandFile = @file_get_contents($replayDirectory . "commandfile.txt");
  $initialState = @file_get_contents($replayDirectory . "origGamestate.txt");
  if (!is_string($commandFile) || !is_string($initialState)) return false;

  $zip = new ZipArchive();
  if ($zip->open($archivePath, ZipArchive::CREATE | ZipArchive::OVERWRITE) !== true) return false;

  $initialState = StripReplayAuthKeys($initialState);
  $added = $zip->addFromString("origGamestate.txt", $initialState)
    && $zip->addFromString("commandfile.txt", $commandFile);
  if (is_file($replayDirectory . REPLAY_LOG_FILENAME)) {
    $added = $added && $zip->addFile($replayDirectory . REPLAY_LOG_FILENAME, REPLAY_LOG_FILENAME);
  }

  $stateHashes = [];
  foreach (ReplayStatePointers($replayDirectory) as $pointer) {
    if (!$added) break;
    $compressed = @file_get_contents(ReplayStateFilename($replayDirectory, $pointer));
    $gamestate = is_string($compressed) ? @gzdecode($compressed) : false;
    $compressed = is_string($gamestate) ? gzencode(StripReplayAuthKeys($gamestate), 3) : false;
    if (!is_string($compressed)) {
      $added = false;
      break;
    }
    $basename = basename(ReplayStateFilename($replayDirectory, $pointer));
    $stateHashes[(string)$pointer] = hash("sha256", StripReplayAuthKeys($gamestate));
    $added = $zip->addFromString($basename, $compressed)
      // Already gzipped; compressing again only costs time.
      && $zip->setCompressionName($basename, ZipArchive::CM_STORE);
  }

  $turnStateHashes = [];
  foreach (glob($replayDirectory . "turn_*-*_Gamestate.txt") ?: [] as $filename) {
    $basename = basename($filename);
    if (!$added) break;
    if (!preg_match('/^turn_[12]-\d+_Gamestate\.txt$/', $basename)) continue;
    $gamestate = @file_get_contents($filename);
    if (!is_string($gamestate)) {
      $added = false;
      break;
    }
    $gamestate = StripReplayAuthKeys($gamestate);
    $turnStateHashes[$basename] = hash("sha256", $gamestate);
    $added = $zip->addFromString($basename, $gamestate);
  }

  // A legacy replay has no (readable) format file; it plays from commands.
  $format = ReadReplayFormat($replayDirectory);
  if ($format !== null) {
    $format["initialStateHash"] = hash("sha256", $initialState);
    $format["stateHashes"] = (object)$stateHashes;
    $format["turnStateHashes"] = (object)$turnStateHashes;
    $added = $added && $zip->addFromString(REPLAY_FORMAT_FILENAME, json_encode($format, JSON_UNESCAPED_SLASHES));
  }

  $metadata = json_decode((string)@file_get_contents($replayDirectory . "replayMetadata.json"), true);
  if (is_array($metadata)) {
    foreach (REPLAY_ARCHIVE_PRIVATE_METADATA as $key) unset($metadata[$key]);
    $added = $added && $zip->addFromString(
      "replayMetadata.json",
      json_encode($metadata, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES)
    );
  }

  $added = $added && $zip->addFromString(REPLAY_ARCHIVE_MANIFEST_FILENAME, json_encode([
    "archiveVersion" => REPLAY_ARCHIVE_VERSION,
    "replayFormatVersion" => $format === null ? null : REPLAY_FORMAT_VERSION,
    "authKeysStripped" => true,
    "exportedAt" => time()
  ], JSON_UNESCAPED_SLASHES));

  if (!$added) {
    $zip->close();
    @unlink($archivePath);
    return false;
  }
  return $zip->close();
}

function RemoveReplayDirectory(string $directory): void
{
  $directory = rtrim($directory, "/\\");
  if (!is_dir($directory)) return;
  foreach (scandir($directory) ?: [] as $entry) {
    if ($entry === "." || $entry === "..") continue;
    $filename = $directory . "/" . $entry;
    if (is_dir($filename) && !is_link($filename)) RemoveReplayDirectory($filename);
    else @unlink($filename);
  }
  @rmdir($directory);
}

function SaveReplayFromGameDirectory(string $gamePath, string $userId, int $playerID, array $metadata, int $maxReplaysSaved, bool $replaceOldest = true): array
{
  $result = [
    "success" => false,
    "message" => "Replay could not be saved. Please try again."
  ];
  $gamePath = rtrim($gamePath, "/\\");
  if (!IsValidReplayUserId($userId)) {
    $result["message"] = "You must be logged in to save replays.";
    return $result;
  }
  $path = __DIR__ . "/../Replays/$userId/";
  if (!is_dir($path) && !mkdir($path, 0777, true) && !is_dir($path)) {
    $result["message"] = "Replay storage could not be created. Please try again.";
    return $result;
  }
  $counter = file_exists($path . "counter.txt") ? (int)trim((string)file_get_contents($path . "counter.txt")) : 1;
  $favoriteLimitMessage = "Replay was not saved because all $maxReplaysSaved replay slots are favorites. Remove a favorite replay or increase your replay slots with Metafy.";
  $slotsFullMessage = "Your $maxReplaysSaved replay slots are full. Delete a saved replay to make room.";
  $savedReplayDirectories = glob($path . "[0-9]*", GLOB_ONLYDIR) ?: [];
  if (!$replaceOldest && count($savedReplayDirectories) >= $maxReplaysSaved) {
    $result["message"] = $slotsFullMessage;
    return $result;
  }
  if (count($savedReplayDirectories) >= $maxReplaysSaved) {
    $allSavedReplaysAreFavorites = true;
    foreach ($savedReplayDirectories as $directory) {
      $metadataPath = $directory . "/replayMetadata.json";
      $existingMetadata = file_exists($metadataPath) ? json_decode(file_get_contents($metadataPath), true) : [];
      if (!is_array($existingMetadata) || ($existingMetadata["favorite"] ?? false) !== true) {
        $allSavedReplaysAreFavorites = false;
        break;
      }
    }
    if ($allSavedReplaysAreFavorites) {
      $result["message"] = $favoriteLimitMessage;
      return $result;
    }
  }
  while (is_dir($path . $counter)) ++$counter;
  $replayPath = $path . $counter;
  if (!is_dir($replayPath) && !mkdir($replayPath, 0777, true)) {
    $result["message"] = "Replay storage could not be created. Please try again.";
    return $result;
  }
  if (
    !copy("$gamePath/origGamestate.txt", "$replayPath/origGamestate.txt") ||
    !copy("$gamePath/commandfile.txt", "$replayPath/commandfile.txt")
  ) {
    RemoveReplayDirectory($replayPath);
    $result["message"] = "Replay files could not be saved. Please try again.";
    return $result;
  }
  $previousTimeLimit = ini_get('max_execution_time');
  @set_time_limit(0);
  $replayWritten = WriteReplayFormat($gamePath, $replayPath);
  if ($previousTimeLimit !== false) @set_time_limit((int)$previousTimeLimit);
  if (!$replayWritten) {
    RemoveReplayDirectory($replayPath);
    $result["message"] = "Replay could not be saved because its state history is incomplete.";
    return $result;
  }
  $replayMetadata = $metadata + [
    "savedByPlayerID" => $playerID,
    "formatVersion" => REPLAY_FORMAT_VERSION,
    "stateCount" => count(ReplayStatePointers($replayPath)),
    "favorite" => false,
    "savedAt" => time()
  ];
  if (file_put_contents(
    "$replayPath/replayMetadata.json",
    json_encode($replayMetadata, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
    LOCK_EX
  ) === false) {
    RemoveReplayDirectory($replayPath);
    $result["message"] = "Replay metadata could not be saved. Please try again.";
    return $result;
  }
  if (file_put_contents($path . "counter.txt", $counter + 1, LOCK_EX) === false) {
    RemoveReplayDirectory($replayPath);
    $result["message"] = "Replay counter could not be updated. Please try again.";
    return $result;
  }
  $deletedReplayNumber = null;
  $replayDirectories = glob($path . "[0-9]*", GLOB_ONLYDIR) ?: [];
  if (!$replaceOldest && count($replayDirectories) > $maxReplaysSaved) {
    RemoveReplayDirectory($replayPath);
    $result["message"] = $slotsFullMessage;
    return $result;
  }
  if (count($replayDirectories) > $maxReplaysSaved) {
    $oldestNonFavorite = INF;
    foreach ($replayDirectories as $directory) {
      $metadataPath = $directory . "/replayMetadata.json";
      $existingMetadata = file_exists($metadataPath) ? json_decode(file_get_contents($metadataPath), true) : [];
      $isFavorite = is_array($existingMetadata) && ($existingMetadata["favorite"] ?? false) === true;
      $replayNumber = (int)basename($directory);
      if (!$isFavorite && $replayNumber < $oldestNonFavorite) $oldestNonFavorite = $replayNumber;
    }
    if (is_infinite($oldestNonFavorite)) {
      RemoveReplayDirectory($replayPath);
      $result["message"] = $favoriteLimitMessage;
      return $result;
    }
    $deletedReplayNumber = (int)$oldestNonFavorite;
    RemoveReplayDirectory($path . $deletedReplayNumber);
  }

  $result = [
    "success" => true,
    "replayNumber" => (int)$counter,
    "message" => "Replay #$counter saved.",
    "deletedReplayNumber" => $deletedReplayNumber,
    "shareUrl" => null
  ];
  try {
    $sharedDir = __DIR__ . "/../Replays/shared/";
    if ((file_exists($sharedDir) || mkdir($sharedDir, 0777, true)) && is_dir($sharedDir)) {
      $shareToken = bin2hex(random_bytes(32));
      $tokenData = json_encode(["userId" => $userId, "replayNumber" => (int)$counter]);
      if (file_put_contents($sharedDir . $shareToken . ".json", $tokenData, LOCK_EX) !== false) {
        $result["shareUrl"] = "/replay/shared?token=$shareToken";
      }
    }
  } catch (Throwable $exception) {
    error_log("Failed to create replay share token: " . $exception->getMessage());
  }
  return $result;
}
