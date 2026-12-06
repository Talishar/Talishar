<?php

/**
 * Moderator List Configuration
 * Centralized list of moderators and editors
 * Update this file to add or remove moderators/editors
 */

function GetModeratorList() {
  return [
    "OotTheMonk",
    "LaustinSpayce",
    "Tower",
    "PvtVoid",
    "Aegisworn",
    "Bluffkin",
    "Fablazing",
    "Bluffkin1"
  ];
}

function GetContributorList() {
  return [
    "sugitime",
    "OotTheMonk",
    "Launch",
    "LaustinSpayce",
    "Star_Seraph",
    "Tower",
    "Etasus",
    "scary987",
    "Celenar",
    "DKGaming",
    "Aegisworn",
    "PvtVoid",
    "Bluffkin",
    "Bluffkin1"
  ];
}

function IsUserContributor($useruid) {
  static $contributorMap = null;
  if ($contributorMap === null) {
    $contributorMap = array_flip(GetContributorList());
  }
  return $useruid !== null && $useruid !== "" && isset($contributorMap[$useruid]);
}

function IsUserModerator($useruid) {
  static $modMap = null;
  if ($modMap === null) {
    $modMap = array_flip(GetModeratorList());
  }
  return isset($modMap[$useruid]);
}

/**
 * Shared JSON gate for moderator-only endpoints.
 * Emits the 401/403 response and exits when the session is not a moderator,
 * otherwise returns the moderator's useruid.
 */
function RequireModeratorSession() {
  if (!isset($_SESSION["useruid"])) {
    http_response_code(401);
    echo json_encode(["error" => "Not logged in"]);
    exit;
  }

  $useruid = $_SESSION["useruid"];
  if (!IsUserModerator($useruid)) {
    http_response_code(403);
    echo json_encode(["error" => "Not authorized"]);
    exit;
  }

  return $useruid;
}

/**
 * Users who may view the settings usage report without being moderators.
 * This grants no other moderator access.
 */
function GetSettingsStatsViewerList() {
  return [
    "norgentum",
    "Blighter"
  ];
}

function IsUserSettingsStatsViewer($useruid) {
  if ($useruid === null || $useruid === "") return false;
  if (IsUserModerator($useruid)) return true;
  static $viewerMap = null;
  if ($viewerMap === null) {
    $viewerMap = array_flip(GetSettingsStatsViewerList());
  }
  return isset($viewerMap[$useruid]);
}

/**
 * JSON gate for the settings usage report: moderators plus GetSettingsStatsViewerList().
 * Same 401/403 responses as RequireModeratorSession().
 */
function RequireSettingsStatsViewerSession() {
  if (!isset($_SESSION["useruid"])) {
    http_response_code(401);
    echo json_encode(["error" => "Not logged in"]);
    exit;
  }

  $useruid = $_SESSION["useruid"];
  if (!IsUserSettingsStatsViewer($useruid)) {
    http_response_code(403);
    echo json_encode(["error" => "Not authorized"]);
    exit;
  }

  return $useruid;
}
