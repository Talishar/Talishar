<?php

// Use the instance counter from GetUniqueId for both the card and its animation.
// The engine ID also contains the card name, which is private for card backs.
function ArsenalViewID(?string $uniqueID): ?string
{
  if (!preg_match('/\A[12];[^;]*;([0-9]+)\z/', $uniqueID ?? "", $parts)) return null;
  return "ars-" . $parts[1];
}

function ArsenalFromDeckViewValue(?string $value): ?string
{
  [$player, $uniqueID] = array_pad(explode(":", $value ?? "", 2), 2, null);
  if ($player !== "1" && $player !== "2") return null;
  $viewID = ArsenalViewID($uniqueID);
  return $viewID === null ? null : $player . ":" . $viewID;
}
