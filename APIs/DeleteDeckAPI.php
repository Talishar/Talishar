<?php

include_once '../Libraries/HTTPLibraries.php';
include_once "../AccountFiles/AccountSessionAPI.php";
include_once "../includes/dbh.inc.php";

SetHeaders();

$_POST = ReadJsonBody();
$decklink = isset($_POST["deckLink"]) ? $_POST["deckLink"] : "";

if (IsUserLoggedIn() && $decklink != "") {
  $sql = "DELETE FROM favoritedeck WHERE decklink=? AND usersId=?";

  $conn = GetDBConnection(DBL_DELETE_DECK_API);
  if (!$conn) ExitJsonResponse(["message" => "Service temporarily unavailable. Please try again later."], 503);
  $stmt = mysqli_stmt_init($conn);
  if (mysqli_stmt_prepare($stmt, $sql)) {
    $userID = LoggedInUser();
    mysqli_stmt_bind_param($stmt, "ss", $decklink, $userID);
    mysqli_stmt_execute($stmt);
    mysqli_stmt_close($stmt);
  }

  mysqli_close($conn);

  $response = new stdClass();
  $response->message = "Deck deleted successfully.";
  echo (json_encode($response));
}

exit;
