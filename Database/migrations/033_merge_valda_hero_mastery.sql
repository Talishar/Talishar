INSERT INTO hero_mastery (userId, heroId, qualifyingGames, displayLevel)
  SELECT src.userId, 'MPG001', src.games, src.frame
  FROM (
    SELECT userId, qualifyingGames AS games, displayLevel AS frame
    FROM hero_mastery
    WHERE heroId = 'HER135'
  ) AS src
  ON DUPLICATE KEY UPDATE
    qualifyingGames = qualifyingGames + src.games,
    displayLevel = COALESCE(displayLevel, src.frame);

DELETE FROM hero_mastery WHERE heroId = 'HER135';

UPDATE hero_mastery_awards SET heroId = 'MPG001' WHERE heroId = 'HER135';
