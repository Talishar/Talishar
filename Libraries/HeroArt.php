<?php

function IsHeroArtToken($altPath): bool
{
  return preg_match('/^heroart:(full|animated|animatedcard|framed:[A-Za-z0-9_-]+|fullart:[A-Za-z0-9_-]+)$/', strval($altPath)) === 1;
}

function IsHeroArtPrefixed($altPath): bool
{
  return str_starts_with(strval($altPath), 'heroart:');
}

function WithoutHeroArtTokens(array $map): array
{
  return array_filter($map, fn($altPath) => !IsHeroArtPrefixed($altPath));
}
