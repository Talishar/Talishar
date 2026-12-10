<?php

// Card and hero alt print image URLs whose card, square and crop images are made when this script or zzCardCodeGenerator.php runs.
$manualImageURLs = [
  "https://legendstory-production-s3-public.s3.amazonaws.com/media/cards/large/IAR257.webp" => "channel_stormgarden_yellow",
];
$manualHeroImageURLs = [
  "https://legendstory-production-s3-public.s3.amazonaws.com/media/cards/large/HER144-RF.webp" => "HER144-RF",
  "https://legendstory-production-s3-public.s3.amazonaws.com/media/cards/large/HER145-RF.webp" => "HER145-RF",
  "https://legendstory-production-s3-public.s3.amazonaws.com/media/cards/large/HER146-RF.webp" => "HER146-RF",
  "https://legendstory-production-s3-public.s3.amazonaws.com/media/cards/large/HER170.webp" => "HER170",
  "https://legendstory-production-s3-public.s3.amazonaws.com/media/cards/large/JA_HER161-RF.webp" => "JA_HER161-RF",
  "https://legendstory-production-s3-public.s3.amazonaws.com/media/cards/large/JA_HER125-CF.webp" => "JA_HER125-CF",
  "https://legendstory-production-s3-public.s3.amazonaws.com/media/cards/large/KO_HER171-MV.webp" => "KO_HER171-MV",
  "https://legendstory-production-s3-public.s3.amazonaws.com/media/cards/large/JA_MST025-MVA.webp" => "JA_MST025-MVA",
  "https://legendstory-production-s3-public.s3.amazonaws.com/media/cards/large/MI_SUP009-MV.webp" => "MI_SUP009-MV",
  "https://legendstory-production-s3-public.s3.amazonaws.com/media/cards/large/IAR106-MV_BACK.webp" => "IAR106-MV_BACK",
  "https://legendstory-production-s3-public.s3.amazonaws.com/media/cards/large/IAR107-MV_BACK.webp" => "IAR107-MV_BACK",
];

function CheckImage($setID, $cardID, $isDuplicate=false, $manualImageURL="", $isHero=false)
{
  $set = substr($setID, 0, 3);
  $number = substr($setID, 3);
  $cardImagesUploadedFolder = __DIR__ . "/../CardImages/media/uploaded/public/cardimages/english/" . $cardID . ".webp"; // !! CardImages/ to be changed for your own folder name
  $cardImagesMissingFolder = __DIR__ . "/../CardImages/media/missing/cardimages/english/" . $cardID . ".webp"; // !! CardImages/ to be changed for your own folder name
  if(!file_exists($cardImagesUploadedFolder))
  {
    if($manualImageURL != "") $imageURL = $manualImageURL;
    else if($isDuplicate) $imageURL= "https://d2h5owxb2ypf43.cloudfront.net/cards/" . $set . NormalizeCardBackID($number) . ".webp";
    else if($number >= 400 && $set == "UPR") $imageURL= "https://d2h5owxb2ypf43.cloudfront.net/cards/" . $set . NormalizeCardBackID($number) . "_A_Back.webp";
    else if($number >= 400 && $set == "DYN") $imageURL= "https://d2h5owxb2ypf43.cloudfront.net/cards/" . $set . NormalizeCardBackID($number) . "_Back.webp";
    else if($number >= 400) $imageURL= "https://d2h5owxb2ypf43.cloudfront.net/cards/" . $set . NormalizeCardBackID($number) . "_BACK.webp";
    else $imageURL = "https://legendstory-production-s3-public.s3.amazonaws.com/media/cards/large/$setID.webp";
    // else $imageURL = "https://legendstory-production-s3-public.s3.amazonaws.com/media/cards/large/$setID-RF.webp";
      
    echo("Image for " . $cardID . " does not exist.<BR>");
    $handler = fopen($cardImagesUploadedFolder, "w");
    $ch = curl_init();
    curl_setopt($ch, CURLOPT_URL, $imageURL);
    curl_setopt($ch, CURLOPT_FILE, $handler);
    curl_setopt($ch, CURLOPT_FAILONERROR, true);
    if(defined('CURLSSLOPT_NATIVE_CA')) curl_setopt($ch, CURLOPT_SSL_OPTIONS, CURLSSLOPT_NATIVE_CA);
    $downloadSucceeded = curl_exec($ch);
    if (!$downloadSucceeded && $manualImageURL == "") {
      fclose($handler);
      $handler = fopen($cardImagesUploadedFolder, "w");
      $imageURLRF = "https://legendstory-production-s3-public.s3.amazonaws.com/media/cards/large/$setID-RF.webp";
      curl_setopt($ch, CURLOPT_URL, $imageURLRF);
      curl_setopt($ch, CURLOPT_FILE, $handler);
      $downloadSucceeded = curl_exec($ch);
    }
    $downloadError = curl_error($ch);
    curl_close($ch);
    fclose($handler);
    clearstatcache(true, $cardImagesUploadedFolder);
    if(!file_exists($cardImagesUploadedFolder) || filesize($cardImagesUploadedFolder) < 10000) {
      if(file_exists($cardImagesUploadedFolder)) unlink($cardImagesUploadedFolder);
      echo("Unable to download a valid image from " . htmlspecialchars($imageURL) . ". " . htmlspecialchars($downloadError) . "<BR>");
      return;
    }
    if(file_exists($cardImagesUploadedFolder))
    {
      $image = imagecreatefromwebp($cardImagesUploadedFolder);
      $image = imagescale($image, 450, 628);
      imagewebp($image, $cardImagesUploadedFolder);
      if(!file_exists($cardImagesMissingFolder)) imagewebp($image, $cardImagesMissingFolder);
    }
  }
  $cardSquaresUploadedFolder = __DIR__ . "/../CardImages/media/uploaded/public/cardsquares/english/" . $cardID . ".webp"; // !! CardImages/ to be changed for your own folder name
  $cardSquaresMissingFolder = __DIR__ . "/../CardImages/media/missing/cardsquares/english/" . $cardID . ".webp"; // !! CardImages/ to be changed for your own folder name
  if(!file_exists($cardSquaresUploadedFolder))
  {
    echo("Concat image for " . $cardID . " does not exist.<BR>");
    if(file_exists($cardImagesUploadedFolder))
    {
      $image = imagecreatefromwebp($cardImagesUploadedFolder);
      $imageTop = imagecrop($image, ['x' => 0, 'y' => 0, 'width' => 450, 'height' => 372]);
      $imageBottom = imagecrop($image, ['x' => 0, 'y' => 550, 'width' => 450, 'height' => 628]);

      $dest = imagecreatetruecolor(450, 450);
      imagecopy($dest, $imageTop, 0, 0, 0, 0, 450, 372);
      imagecopy($dest, $imageBottom, 0, 373, 0, 0, 450, 78);

      if(!file_exists($cardSquaresUploadedFolder)) imagewebp($dest, $cardSquaresMissingFolder);
    }
  }
  $cardCropsUploadedFolder = __DIR__ . "/../CardImages/media/uploaded/public/crops/" . $cardID . "_cropped.webp"; // !! CardImages/ to be changed for your own folder name
  $cardCropsMissingFolder = __DIR__ . "/../CardImages/media/missing/crops/" . $cardID . "_cropped.webp"; // !! CardImages/ to be changed for your own folder name
  if(!file_exists($cardCropsUploadedFolder))
  {
    echo("Crop image for " . $cardID . " does not exist.<BR>");
    if(file_exists($cardImagesUploadedFolder))
    {
      echo("Attempting to convert image for " . $cardID . " to crops.<BR>");
      $image = imagecreatefromwebp($cardImagesUploadedFolder);
      $image = imagecrop($image, ['x' => 50, 'y' => 100, 'width' => 350, 'height' => 270]);
      $heroCrop = $isHero ? HeroCropFromLargeImage($setID, $manualImageURL) : null;
      if(!file_exists($cardCropsUploadedFolder)) imagewebp($heroCrop ?? $image, $cardCropsMissingFolder, $heroCrop ? 92 : -1);
      if($isHero) imagepng($image, __DIR__ . "/../CardImages/media/missing/crops/" . $cardID . "_cropped.png"); // Shared replay link previews can only decode PNG crops
    }
  }
}

// Hero banners are shown far larger than the 450x628 card, so crop them from the full-size LSS image.
// Keep in sync with CardImages/scripts/regenerateHeroCrops.js.
function HeroCropFromLargeImage($setID, $manualImageURL="")
{
  $urls = $manualImageURL != "" ? [$manualImageURL] : array_map(
    fn($suffix) => "https://legendstory-production-s3-public.s3.amazonaws.com/media/cards/large/$setID$suffix.webp",
    ["", "-RF", "-CF"]
  );
  foreach($urls as $url) {
    $ch = curl_init($url);
    curl_setopt_array($ch, [CURLOPT_RETURNTRANSFER => true, CURLOPT_FAILONERROR => true, CURLOPT_TIMEOUT => 20]);
    if(defined('CURLSSLOPT_NATIVE_CA')) curl_setopt($ch, CURLOPT_SSL_OPTIONS, CURLSSLOPT_NATIVE_CA);
    $data = curl_exec($ch);
    curl_close($ch);
    $card = is_string($data) && strlen($data) >= 10000 ? @imagecreatefromstring($data) : false;
    if($card === false) continue;
    $scale = imagesx($card) / 546;
    return imagecrop($card, ['x' => (int)round(62 * $scale), 'y' => (int)round(114 * $scale), 'width' => (int)round(422 * $scale), 'height' => (int)round(314 * $scale)]);
  }
  return null;
}

function HeroFullArtFromScan($card, $cardID)
{
  $uploaded = __DIR__ . "/../CardImages/media/uploaded/public/crops/" . $cardID . "_fullart.webp";
  $missing = __DIR__ . "/../CardImages/media/missing/crops/" . $cardID . "_fullart.webp";
  if(file_exists($uploaded) || file_exists($missing)) return;
  foreach($card->printings as $printing) {
    $variations = $printing->art_variations ?? [];
    $sides = $printing->double_sided_card_info ?? [];
    if(!in_array("FA", $variations) || in_array("AA", $variations) || count($sides) == 0 || $sides[0]->is_front || !empty($sides[0]->is_DFC) || !str_ends_with($printing->image_url, "_BACK.webp")) continue;
    $ch = curl_init($printing->image_url);
    curl_setopt_array($ch, [CURLOPT_RETURNTRANSFER => true, CURLOPT_FAILONERROR => true, CURLOPT_TIMEOUT => 20]);
    if(defined('CURLSSLOPT_NATIVE_CA')) curl_setopt($ch, CURLOPT_SSL_OPTIONS, CURLSSLOPT_NATIVE_CA);
    $data = curl_exec($ch);
    curl_close($ch);
    $scan = is_string($data) && strlen($data) >= 10000 ? @imagecreatefromstring($data) : false;
    if($scan === false) continue;
    $scale = imagesx($scan) / 546;
    $size = (int)round(422 * $scale);
    echo("Full art for " . $cardID . " created from " . htmlspecialchars($printing->image_url) . ".<BR>");
    imagewebp(imagecrop($scan, ['x' => (int)round(62 * $scale), 'y' => (int)round(60 * $scale), 'width' => $size, 'height' => $size]), $missing, 92);
    return;
  }
}

function HeroPrintImages($card)
{
  foreach($card->printings as $printing) {
    $url = $printing->image_url ?? "";
    if(!str_ends_with($url, ".webp") || str_ends_with($url, "_BACK.webp")) continue;
    $printID = pathinfo(parse_url($url, PHP_URL_PATH) ?? "", PATHINFO_FILENAME);
    if(!preg_match('/^[A-Za-z0-9_-]+$/', $printID)) continue;
    CheckImage($printing->id, $printID, false, $url, true);
  }
}

function NormalizeCardBackID($id)
{
  if($id < 400) return $id;
  $newId = $id - 400;
  $str = $newId;
  if($newId < 100) $str = "0" . $str;
  if($newId < 10) $str = "0" . $str;
  return $str;
}

function RunManualImageDownload($input, $outputCardID="", $isHero=false)
{
  $setID = strtoupper(trim($input));
  $imageURL = "";

  if(filter_var($input, FILTER_VALIDATE_URL)) {
    $urlParts = parse_url($input);
    $allowedHost = "legendstory-production-s3-public.s3.amazonaws.com";
    if(($urlParts['scheme'] ?? '') != 'https' || ($urlParts['host'] ?? '') != $allowedHost) {
      throw new InvalidArgumentException("Only HTTPS card images from $allowedHost are supported.");
    }
    $filename = pathinfo($urlParts['path'] ?? '', PATHINFO_FILENAME);
    if(!preg_match('/^([A-Z]{2}_)?([A-Z]{3}[0-9]{3})(?:-[A-Z0-9]+)?(_BACK)?$/i', $filename, $matches)) {
      throw new InvalidArgumentException("The URL filename must be a printing ID such as IAR254 or JA_HER125-CF.");
    }
    $setID = strtoupper($matches[2]);
    if($outputCardID == "" && ($matches[1] != "" || !empty($matches[3]))) $outputCardID = $filename;
    $imageURL = $input;
  }

  if(!preg_match('/^[A-Z]{3}[0-9]{3}$/', $setID)) {
    throw new InvalidArgumentException("Use a set ID such as IAR254, or a full LSS card-image URL.");
  }

  if($outputCardID == "") $outputCardID = $setID;
  if(!preg_match('/^[A-Za-z0-9_-]+$/', $outputCardID)) {
    throw new InvalidArgumentException("The output card ID may only contain letters, numbers, underscores, and hyphens.");
  }

  CheckImage($setID, $outputCardID, false, $imageURL, $isHero);

  // Normal generator downloads are staged in media/missing. A manual import is
  // explicitly requested, so also put every generated variant in uploaded/public.
  $generatedFiles = [
    __DIR__ . "/../CardImages/media/missing/cardimages/english/$outputCardID.webp" =>
      __DIR__ . "/../CardImages/media/uploaded/public/cardimages/english/$outputCardID.webp",
    __DIR__ . "/../CardImages/media/missing/cardsquares/english/$outputCardID.webp" =>
      __DIR__ . "/../CardImages/media/uploaded/public/cardsquares/english/$outputCardID.webp",
    __DIR__ . "/../CardImages/media/missing/crops/{$outputCardID}_cropped.webp" =>
      __DIR__ . "/../CardImages/media/uploaded/public/crops/{$outputCardID}_cropped.webp",
  ];
  foreach($generatedFiles as $source => $destination) {
    if(file_exists($source) && !file_exists($destination)) copy($source, $destination);
  }
}

foreach($manualImageURLs as $manualImageURL => $outputCardID) {
  RunManualImageDownload($manualImageURL, $outputCardID);
}
foreach($manualHeroImageURLs as $manualImageURL => $outputCardID) {
  RunManualImageDownload($manualImageURL, $outputCardID, true);
}

// Run this file directly to force an image download. Including it from the card
// code generator continues to only define the functions above.
if(realpath($_SERVER['SCRIPT_FILENAME'] ?? '') === __FILE__) {
  try {
    if(PHP_SAPI === 'cli') {
      $input = $argv[1] ?? '';
      $outputCardID = $argv[2] ?? '';
    }
    else {
      $input = $_GET['url'] ?? ($_GET['cardID'] ?? '');
      $outputCardID = $_GET['outputCardID'] ?? '';
    }

    if($input == '') {
      if(count($manualImageURLs) > 0 || count($manualHeroImageURLs) > 0) exit(0);
      echo "Usage: php zzImageConverter.php IAR254 [outputCardID]\n";
      echo "   or: php zzImageConverter.php https://legendstory-production-s3-public.s3.amazonaws.com/media/cards/large/IAR254.webp [outputCardID]\n";
      exit(1);
    }

    RunManualImageDownload($input, $outputCardID);
  }
  catch(Throwable $error) {
    echo "Error: " . $error->getMessage() . (PHP_SAPI === 'cli' ? "\n" : "<BR>");
    exit(1);
  }
}
