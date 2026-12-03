<?php

declare(strict_types=1);

use PHPUnit\Framework\TestCase;

require_once __DIR__ . '/../../Libraries/ReplayLibraries.php';

class ReplayLibrariesTest extends TestCase
{
    private string $gameDirectory;
    private string $replayDirectory;

    protected function setUp(): void
    {
        $root = sys_get_temp_dir() . '/talishar-replay-' . bin2hex(random_bytes(6));
        $this->gameDirectory = $root . '/game';
        $this->replayDirectory = $root . '/replay';
        mkdir($this->gameDirectory, 0700, true);
        mkdir($this->replayDirectory, 0700, true);
    }

    protected function tearDown(): void
    {
        foreach ([$this->gameDirectory, $this->replayDirectory] as $directory) {
            foreach (glob($directory . '/*') ?: [] as $filename) unlink($filename);
            rmdir($directory);
        }
        rmdir(dirname($this->gameDirectory));
    }

    public function testSnapshotPointerMatchesCommandFileAfterPointerHeaderIsAdded(): void
    {
        file_put_contents($this->gameDirectory . '/commandfile.txt', "1 StartTurn 1 0\r\n1 27 card 0 0\r\n");
        file_put_contents($this->gameDirectory . '/gamestate.txt', "state after playing the card\r\n");

        $pointer = SaveReplayStateSnapshot($this->gameDirectory);

        self::assertSame(2, $pointer);
        self::assertSame(
            "state after playing the card\r\n",
            gzdecode((string)file_get_contents(ReplayStateFilename($this->gameDirectory, 2)))
        );
    }

    public function testCommandOnlyReplayIsRecognizedAsLegacy(): void
    {
        file_put_contents($this->replayDirectory . '/commandfile.txt', "1 99 0 0 0\r\n");
        file_put_contents($this->replayDirectory . '/origGamestate.txt', "legacy initial state");

        self::assertNull(ReadReplayFormat($this->replayDirectory));
        self::assertFalse(ValidateReplayStateFiles($this->replayDirectory));
    }

    public function testReplayRequestIdentifiersKeepExistingValidationRules(): void
    {
        self::assertTrue(IsValidReplayUserId('Player_1-test'));
        self::assertFalse(IsValidReplayUserId(''));
        self::assertFalse(IsValidReplayUserId('../Player'));

        self::assertSame(12, ParsePositiveReplayNumber(12));
        self::assertSame(12, ParsePositiveReplayNumber('12'));
        self::assertNull(ParsePositiveReplayNumber(0));
        self::assertNull(ParsePositiveReplayNumber('1.5'));
        self::assertNull(ParsePositiveReplayNumber('-1'));
    }

    public function testUserReplayPathHasTheEndpointCompatibleShape(): void
    {
        self::assertSame('../Replays/Player_1/12/', UserReplayPath('Player_1', 12));
        self::assertSame('../Replays/Player_1/12', UserReplayPath('Player_1', 12, false));
    }

    public function testFormatPackagesAndVerifiesExactStates(): void
    {
        $commands = "1 StartTurn 1 0\r\n1 99 0 0 0\r\n";
        $initialState = "initial state\r\n";
        $resultState = "exact resulting state\r\n";
        file_put_contents($this->gameDirectory . '/commandfile.txt', $commands);
        file_put_contents($this->gameDirectory . '/gamestate.txt', $resultState);
        file_put_contents($this->gameDirectory . '/turn_1-1_Gamestate.txt', "turn one state\r\n");
        self::assertSame(2, SaveReplayStateSnapshot($this->gameDirectory));
        file_put_contents($this->replayDirectory . '/commandfile.txt', $commands);
        file_put_contents($this->replayDirectory . '/origGamestate.txt', $initialState);
        file_put_contents($this->replayDirectory . '/replayStartGamestate.txt', $initialState);

        self::assertTrue(WriteReplayFormat($this->gameDirectory, $this->replayDirectory));
        self::assertTrue(ValidateReplayStateFiles($this->replayDirectory));
        self::assertSame(2, NextReplayStatePointer($this->replayDirectory, 0));
        self::assertNull(NextReplayStatePointer($this->replayDirectory, 2));
        self::assertSame($resultState, ReadReplayStateSnapshot($this->replayDirectory, 2));
        self::assertSame("turn one state\r\n", ReadReplayTurnSnapshot($this->replayDirectory, 1, 1));
        self::assertSame($initialState, ReadReplayInitialStateSnapshot($this->replayDirectory));
    }

    public function testCorruptStateIsRejectedInsteadOfSilentlyPlayed(): void
    {
        $commands = "1 99 0 0 0\r\n";
        file_put_contents($this->gameDirectory . '/commandfile.txt', $commands);
        file_put_contents($this->gameDirectory . '/gamestate.txt', "valid state");
        SaveReplayStateSnapshot($this->gameDirectory);
        file_put_contents($this->replayDirectory . '/commandfile.txt', $commands);
        file_put_contents($this->replayDirectory . '/origGamestate.txt', "initial state");
        self::assertTrue(WriteReplayFormat($this->gameDirectory, $this->replayDirectory));

        file_put_contents(ReplayStateFilename($this->replayDirectory, 1), gzencode("different state"));

        self::assertFalse(ValidateReplayStateFiles($this->replayDirectory));
        self::assertNull(ReadReplayStateSnapshot($this->replayDirectory, 1));
    }

    public function testArchiveHoldsReplayFilesWithoutPrivateMetadata(): void
    {
        $keys = str_repeat('a1', 32) . "\r\n" . str_repeat('B2', 32) . "\r\n";
        $commands = "1 StartTurn 1 0\r\n1 99 0 0 0\r\n";
        file_put_contents($this->gameDirectory . '/commandfile.txt', $commands);
        file_put_contents($this->gameDirectory . '/gamestate.txt', "resulting state\r\n" . $keys);
        file_put_contents($this->gameDirectory . '/turn_1-1_Gamestate.txt', "turn one state\r\n" . $keys);
        SaveReplayStateSnapshot($this->gameDirectory);
        file_put_contents($this->replayDirectory . '/commandfile.txt', $commands);
        file_put_contents($this->replayDirectory . '/origGamestate.txt', "initial state\r\n" . $keys . "after keys\r\n");
        self::assertTrue(WriteReplayFormat($this->gameDirectory, $this->replayDirectory));
        file_put_contents($this->replayDirectory . '/replayMetadata.json', json_encode([
            'p1DisplayName' => 'Alice', 'note' => 'private', 'favorite' => true
        ]));
        file_put_contents($this->replayDirectory . '/unrelated.txt', 'not part of the replay');

        $archivePath = $this->replayDirectory . '/../archive.zip';
        $extractDirectory = $this->replayDirectory . '/../extracted';
        try {
            self::assertTrue(BuildReplayArchive($this->replayDirectory, $archivePath));
            $zip = new ZipArchive();
            self::assertTrue($zip->open($archivePath));
            $names = [];
            for ($i = 0; $i < $zip->numFiles; ++$i) $names[] = $zip->getNameIndex($i);
            sort($names);
            self::assertSame([
                'commandfile.txt',
                'origGamestate.txt',
                'replayFormat.json',
                'replayMetadata.json',
                'replayState_2.txt.gz',
                'talisharReplay.json',
                'turn_1-1_Gamestate.txt'
            ], $names);
            self::assertSame($commands, $zip->getFromName('commandfile.txt'));
            self::assertSame("initial state\r\n\r\n\r\nafter keys\r\n", $zip->getFromName('origGamestate.txt'));
            self::assertSame("turn one state\r\n\r\n\r\n", $zip->getFromName('turn_1-1_Gamestate.txt'));
            self::assertSame("resulting state\r\n\r\n\r\n", gzdecode((string)$zip->getFromName('replayState_2.txt.gz')));
            self::assertSame(['p1DisplayName' => 'Alice'], json_decode((string)$zip->getFromName('replayMetadata.json'), true));
            self::assertSame(1, json_decode((string)$zip->getFromName('talisharReplay.json'), true)['archiveVersion']);

            // The rewritten hashes must still validate once the archive is unpacked.
            self::assertTrue($zip->extractTo($extractDirectory));
            $zip->close();
            self::assertTrue(ValidateReplayStateFiles($extractDirectory));
        } finally {
            @unlink($archivePath);
            foreach (glob($extractDirectory . '/*') ?: [] as $filename) unlink($filename);
            @rmdir($extractDirectory);
        }
    }

    public function testStripReplayAuthKeysLeavesOtherLinesAlone(): void
    {
        $key = str_repeat('0f', 32);
        self::assertSame(
            "short abc\r\n\r\n{$key}0\r\nx $key\r\n\n",
            StripReplayAuthKeys("short abc\r\n$key\r\n{$key}0\r\nx $key\r\n$key\n")
        );
    }

    public function testArchiveRefusesDirectoryWithoutReplayFiles(): void
    {
        $archivePath = $this->replayDirectory . '/../archive.zip';
        self::assertFalse(BuildReplayArchive($this->replayDirectory, $archivePath));
        self::assertFileDoesNotExist($archivePath);
    }
}
