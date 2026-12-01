<?php

// class 10000_year_reunion_red extends Card {

//   function __construct($controller) {
//     $this->cardID = "10000_year_reunion_red";
//     $this->controller = $controller;
//     }

//   function PlayAbility($from, $resourcesPaid, $target = '-', $additionalCosts = '-', $uniqueID = '-1', $layerIndex = -1) {
//     return "";
//   }
// }


// class a_drop_in_the_ocean_blue extends Card {

//   function __construct($controller) {
//     $this->cardID = "a_drop_in_the_ocean_blue";
//     $this->controller = $controller;
//     }

//   function PlayAbility($from, $resourcesPaid, $target = '-', $additionalCosts = '-', $uniqueID = '-1', $layerIndex = -1) {
//     return "";
//   }
// }


// class aqua_laps extends Card {

//   function __construct($controller) {
//     $this->cardID = "aqua_laps";
//     $this->controller = $controller;
//     }

//   function PlayAbility($from, $resourcesPaid, $target = '-', $additionalCosts = '-', $uniqueID = '-1', $layerIndex = -1) {
//     return "";
//   }
// }


// class aqua_seeing_shell extends Card {

//   function __construct($controller) {
//     $this->cardID = "aqua_seeing_shell";
//     $this->controller = $controller;
//     }

//   function PlayAbility($from, $resourcesPaid, $target = '-', $additionalCosts = '-', $uniqueID = '-1', $layerIndex = -1) {
//     return "";
//   }
// }


// class arousing_wave extends Card {

//   function __construct($controller) {
//     $this->cardID = "arousing_wave";
//     $this->controller = $controller;
//     }

//   function PlayAbility($from, $resourcesPaid, $target = '-', $additionalCosts = '-', $uniqueID = '-1', $layerIndex = -1) {
//     return "";
//   }
// }

class art_of_desire extends BaseCard {
  function PlayAbility($from, $resourcesPaid, $target = '-', $additionalCosts = '-', $uniqueID = '-1', $layerIndex = -1) {
    return "";
  }

  function AddOnHitTrigger($uniqueID, $source, $targetPlayer, $check) {
    return HeroHitTrigger($this->controller, $this->cardID, $check);
  }

  function HitEffect($cardID, $from = '-', $uniqueID = -1, $target = '-') {
    global $defPlayer;
    $deck = new Deck($defPlayer);
    $deck->BanishTop("Source-" . $this->cardID, banishedBy: $this->cardID, banisher:$this->controller);
  }

  function ProcessTrigger($uniqueID, $target = '-', $additionalCosts = '-', $from = '-') {
    Draw($this->controller);
    GainHealth(1, $this->controller);
  }
}

class art_of_desire_body_red extends Card {
  function __construct($controller) {
    $this->cardID = "art_of_desire_body_red";
    $this->controller = $controller;
    $this->baseCard = new art_of_desire($this->cardID, $this->controller);
  }

  function BanishByEffect($cardID, $player) {
    if (ColorContains($cardID, 1, $player))
      AddLayer("TRIGGER", $this->controller, $this->cardID);
  }
}


class art_of_desire_mind_blue extends Card {
  function __construct($controller) {
    $this->cardID = "art_of_desire_mind_blue";
    $this->controller = $controller;
    $this->baseCard = new art_of_desire($this->cardID, $this->controller);
  }

  function BanishByEffect($cardID, $player) {
    if (ColorContains($cardID, 3, $player))
      AddLayer("TRIGGER", $this->controller, $this->cardID);
  }
}

class art_of_desire_soul_yellow extends Card {
  function __construct($controller) {
    $this->cardID = "art_of_desire_soul_yellow";
    $this->controller = $controller;
    $this->baseCard = new art_of_desire($this->cardID, $this->controller);
  }

  function BanishByEffect($cardID, $player) {
    if (ColorContains($cardID, 2, $player))
      AddLayer("TRIGGER", $this->controller, $this->cardID);
  }
}


// class aspect_of_tiger_body_red extends Card {

//   function __construct($controller) {
//     $this->cardID = "aspect_of_tiger_body_red";
//     $this->controller = $controller;
//     }

//   function PlayAbility($from, $resourcesPaid, $target = '-', $additionalCosts = '-', $uniqueID = '-1', $layerIndex = -1) {
//     return "";
//   }
// }


// class aspect_of_tiger_mind_blue extends Card {

//   function __construct($controller) {
//     $this->cardID = "aspect_of_tiger_mind_blue";
//     $this->controller = $controller;
//     }

//   function PlayAbility($from, $resourcesPaid, $target = '-', $additionalCosts = '-', $uniqueID = '-1', $layerIndex = -1) {
//     return "";
//   }
// }


// class aspect_of_tiger_soul_yellow extends Card {

//   function __construct($controller) {
//     $this->cardID = "aspect_of_tiger_soul_yellow";
//     $this->controller = $controller;
//     }

//   function PlayAbility($from, $resourcesPaid, $target = '-', $additionalCosts = '-', $uniqueID = '-1', $layerIndex = -1) {
//     return "";
//   }
// }


// class astral_etchings_red extends Card {

//   function __construct($controller) {
//     $this->cardID = "astral_etchings_red";
//     $this->controller = $controller;
//     }

//   function PlayAbility($from, $resourcesPaid, $target = '-', $additionalCosts = '-', $uniqueID = '-1', $layerIndex = -1) {
//     return "";
//   }
// }


// class astral_etchings_yellow extends Card {

//   function __construct($controller) {
//     $this->cardID = "astral_etchings_yellow";
//     $this->controller = $controller;
//     }

//   function PlayAbility($from, $resourcesPaid, $target = '-', $additionalCosts = '-', $uniqueID = '-1', $layerIndex = -1) {
//     return "";
//   }
// }


// class astral_etchings_blue extends Card {

//   function __construct($controller) {
//     $this->cardID = "astral_etchings_blue";
//     $this->controller = $controller;
//     }

//   function PlayAbility($from, $resourcesPaid, $target = '-', $additionalCosts = '-', $uniqueID = '-1', $layerIndex = -1) {
//     return "";
//   }
// }


// class attune_with_cosmic_vibrations_blue extends Card {

//   function __construct($controller) {
//     $this->cardID = "attune_with_cosmic_vibrations_blue";
//     $this->controller = $controller;
//     }

//   function PlayAbility($from, $resourcesPaid, $target = '-', $additionalCosts = '-', $uniqueID = '-1', $layerIndex = -1) {
//     return "";
//   }
// }


// class battlefront_bastion_red extends Card {

//   function __construct($controller) {
//     $this->cardID = "battlefront_bastion_red";
//     $this->controller = $controller;
//     }

//   function PlayAbility($from, $resourcesPaid, $target = '-', $additionalCosts = '-', $uniqueID = '-1', $layerIndex = -1) {
//     return "";
//   }
// }


// class battlefront_bastion_yellow extends Card {

//   function __construct($controller) {
//     $this->cardID = "battlefront_bastion_yellow";
//     $this->controller = $controller;
//     }

//   function PlayAbility($from, $resourcesPaid, $target = '-', $additionalCosts = '-', $uniqueID = '-1', $layerIndex = -1) {
//     return "";
//   }
// }


// class beckoning_mistblade extends Card {

//   function __construct($controller) {
//     $this->cardID = "beckoning_mistblade";
//     $this->controller = $controller;
//     }

//   function PlayAbility($from, $resourcesPaid, $target = '-', $additionalCosts = '-', $uniqueID = '-1', $layerIndex = -1) {
//     return "";
//   }
// }


// class big_blue_sky_blue extends Card {

//   function __construct($controller) {
//     $this->cardID = "big_blue_sky_blue";
//     $this->controller = $controller;
//     }

//   function PlayAbility($from, $resourcesPaid, $target = '-', $additionalCosts = '-', $uniqueID = '-1', $layerIndex = -1) {
//     return "";
//   }
// }


// class biting_breeze_red extends Card {

//   function __construct($controller) {
//     $this->cardID = "biting_breeze_red";
//     $this->controller = $controller;
//     }

//   function PlayAbility($from, $resourcesPaid, $target = '-', $additionalCosts = '-', $uniqueID = '-1', $layerIndex = -1) {
//     return "";
//   }
// }


// class biting_breeze_yellow extends Card {

//   function __construct($controller) {
//     $this->cardID = "biting_breeze_yellow";
//     $this->controller = $controller;
//     }

//   function PlayAbility($from, $resourcesPaid, $target = '-', $additionalCosts = '-', $uniqueID = '-1', $layerIndex = -1) {
//     return "";
//   }
// }


// class biting_breeze_blue extends Card {

//   function __construct($controller) {
//     $this->cardID = "biting_breeze_blue";
//     $this->controller = $controller;
//     }

//   function PlayAbility($from, $resourcesPaid, $target = '-', $additionalCosts = '-', $uniqueID = '-1', $layerIndex = -1) {
//     return "";
//   }
// }


// class blanch_red extends Card {

//   function __construct($controller) {
//     $this->cardID = "blanch_red";
//     $this->controller = $controller;
//     }

//   function PlayAbility($from, $resourcesPaid, $target = '-', $additionalCosts = '-', $uniqueID = '-1', $layerIndex = -1) {
//     return "";
//   }
// }


// class blanch_yellow extends Card {

//   function __construct($controller) {
//     $this->cardID = "blanch_yellow";
//     $this->controller = $controller;
//     }

//   function PlayAbility($from, $resourcesPaid, $target = '-', $additionalCosts = '-', $uniqueID = '-1', $layerIndex = -1) {
//     return "";
//   }
// }


// class blanch_blue extends Card {

//   function __construct($controller) {
//     $this->cardID = "blanch_blue";
//     $this->controller = $controller;
//     }

//   function PlayAbility($from, $resourcesPaid, $target = '-', $additionalCosts = '-', $uniqueID = '-1', $layerIndex = -1) {
//     return "";
//   }
// }


// class bonds_of_agony_blue extends Card {

//   function __construct($controller) {
//     $this->cardID = "bonds_of_agony_blue";
//     $this->controller = $controller;
//     }

//   function PlayAbility($from, $resourcesPaid, $target = '-', $additionalCosts = '-', $uniqueID = '-1', $layerIndex = -1) {
//     return "";
//   }
// }


// class bonds_of_attraction_red extends Card {

//   function __construct($controller) {
//     $this->cardID = "bonds_of_attraction_red";
//     $this->controller = $controller;
//     }

//   function PlayAbility($from, $resourcesPaid, $target = '-', $additionalCosts = '-', $uniqueID = '-1', $layerIndex = -1) {
//     return "";
//   }
// }


// class bonds_of_attraction_yellow extends Card {

//   function __construct($controller) {
//     $this->cardID = "bonds_of_attraction_yellow";
//     $this->controller = $controller;
//     }

//   function PlayAbility($from, $resourcesPaid, $target = '-', $additionalCosts = '-', $uniqueID = '-1', $layerIndex = -1) {
//     return "";
//   }
// }


// class bonds_of_attraction_blue extends Card {

//   function __construct($controller) {
//     $this->cardID = "bonds_of_attraction_blue";
//     $this->controller = $controller;
//     }

//   function PlayAbility($from, $resourcesPaid, $target = '-', $additionalCosts = '-', $uniqueID = '-1', $layerIndex = -1) {
//     return "";
//   }
// }


// class bonds_of_memory_red extends Card {

//   function __construct($controller) {
//     $this->cardID = "bonds_of_memory_red";
//     $this->controller = $controller;
//     }

//   function PlayAbility($from, $resourcesPaid, $target = '-', $additionalCosts = '-', $uniqueID = '-1', $layerIndex = -1) {
//     return "";
//   }
// }


// class bonds_of_memory_yellow extends Card {

//   function __construct($controller) {
//     $this->cardID = "bonds_of_memory_yellow";
//     $this->controller = $controller;
//     }

//   function PlayAbility($from, $resourcesPaid, $target = '-', $additionalCosts = '-', $uniqueID = '-1', $layerIndex = -1) {
//     return "";
//   }
// }


// class bonds_of_memory_blue extends Card {

//   function __construct($controller) {
//     $this->cardID = "bonds_of_memory_blue";
//     $this->controller = $controller;
//     }

//   function PlayAbility($from, $resourcesPaid, $target = '-', $additionalCosts = '-', $uniqueID = '-1', $layerIndex = -1) {
//     return "";
//   }
// }


// class breed_anger_red extends Card {

//   function __construct($controller) {
//     $this->cardID = "breed_anger_red";
//     $this->controller = $controller;
//     }

//   function PlayAbility($from, $resourcesPaid, $target = '-', $additionalCosts = '-', $uniqueID = '-1', $layerIndex = -1) {
//     return "";
//   }
// }


// class breed_anger_yellow extends Card {

//   function __construct($controller) {
//     $this->cardID = "breed_anger_yellow";
//     $this->controller = $controller;
//     }

//   function PlayAbility($from, $resourcesPaid, $target = '-', $additionalCosts = '-', $uniqueID = '-1', $layerIndex = -1) {
//     return "";
//   }
// }


// class breed_anger_blue extends Card {

//   function __construct($controller) {
//     $this->cardID = "breed_anger_blue";
//     $this->controller = $controller;
//     }

//   function PlayAbility($from, $resourcesPaid, $target = '-', $additionalCosts = '-', $uniqueID = '-1', $layerIndex = -1) {
//     return "";
//   }
// }


// class chase_the_tail_red extends Card {

//   function __construct($controller) {
//     $this->cardID = "chase_the_tail_red";
//     $this->controller = $controller;
//     }

//   function PlayAbility($from, $resourcesPaid, $target = '-', $additionalCosts = '-', $uniqueID = '-1', $layerIndex = -1) {
//     return "";
//   }
// }


// class companion_of_the_claw_red extends Card {

//   function __construct($controller) {
//     $this->cardID = "companion_of_the_claw_red";
//     $this->controller = $controller;
//     }

//   function PlayAbility($from, $resourcesPaid, $target = '-', $additionalCosts = '-', $uniqueID = '-1', $layerIndex = -1) {
//     return "";
//   }
// }


// class companion_of_the_claw_yellow extends Card {

//   function __construct($controller) {
//     $this->cardID = "companion_of_the_claw_yellow";
//     $this->controller = $controller;
//     }

//   function PlayAbility($from, $resourcesPaid, $target = '-', $additionalCosts = '-', $uniqueID = '-1', $layerIndex = -1) {
//     return "";
//   }
// }


// class companion_of_the_claw_blue extends Card {

//   function __construct($controller) {
//     $this->cardID = "companion_of_the_claw_blue";
//     $this->controller = $controller;
//     }

//   function PlayAbility($from, $resourcesPaid, $target = '-', $additionalCosts = '-', $uniqueID = '-1', $layerIndex = -1) {
//     return "";
//   }
// }


// class cosmic_awakening_blue extends Card {

//   function __construct($controller) {
//     $this->cardID = "cosmic_awakening_blue";
//     $this->controller = $controller;
//     }

//   function PlayAbility($from, $resourcesPaid, $target = '-', $additionalCosts = '-', $uniqueID = '-1', $layerIndex = -1) {
//     return "";
//   }
// }


// class cosmo_scroll_of_ancestral_tapestry extends Card {

//   function __construct($controller) {
//     $this->cardID = "cosmo_scroll_of_ancestral_tapestry";
//     $this->controller = $controller;
//     }

//   function PlayAbility($from, $resourcesPaid, $target = '-', $additionalCosts = '-', $uniqueID = '-1', $layerIndex = -1) {
//     return "";
//   }
// }


// class deep_blue_sea_blue extends Card {

//   function __construct($controller) {
//     $this->cardID = "deep_blue_sea_blue";
//     $this->controller = $controller;
//     }

//   function PlayAbility($from, $resourcesPaid, $target = '-', $additionalCosts = '-', $uniqueID = '-1', $layerIndex = -1) {
//     return "";
//   }
// }


// class dense_blue_mist_blue extends Card {

//   function __construct($controller) {
//     $this->cardID = "dense_blue_mist_blue";
//     $this->controller = $controller;
//     }

//   function PlayAbility($from, $resourcesPaid, $target = '-', $additionalCosts = '-', $uniqueID = '-1', $layerIndex = -1) {
//     return "";
//   }
// }


// class desires_of_flesh_red extends Card {

//   function __construct($controller) {
//     $this->cardID = "desires_of_flesh_red";
//     $this->controller = $controller;
//     }

//   function PlayAbility($from, $resourcesPaid, $target = '-', $additionalCosts = '-', $uniqueID = '-1', $layerIndex = -1) {
//     return "";
//   }
// }


// class desires_of_flesh_yellow extends Card {

//   function __construct($controller) {
//     $this->cardID = "desires_of_flesh_yellow";
//     $this->controller = $controller;
//     }

//   function PlayAbility($from, $resourcesPaid, $target = '-', $additionalCosts = '-', $uniqueID = '-1', $layerIndex = -1) {
//     return "";
//   }
// }


// class desires_of_flesh_blue extends Card {

//   function __construct($controller) {
//     $this->cardID = "desires_of_flesh_blue";
//     $this->controller = $controller;
//     }

//   function PlayAbility($from, $resourcesPaid, $target = '-', $additionalCosts = '-', $uniqueID = '-1', $layerIndex = -1) {
//     return "";
//   }
// }


class double_trouble extends BaseCard {
  function PlayAbility($from, $resourcesPaid, $target = '-', $additionalCosts = '-', $uniqueID = '-1', $layerIndex = -1) {
    return "";
  }

  function AddOnHitTrigger($uniqueID, $source, $targetPlayer, $check) {
    if (NumAttackReactionsPlayed() <= 1)
      return false;
    return HeroHitTrigger($this->controller, $this->cardID, $check);
  }

  function PowerModifier($from = '', $resourcesPaid = 0, $repriseActive = -1, $attackID = '-') {
    return NumAttackReactionsPlayed() > 1 ? 2 : 0;
  }

  function HitEffect($cardID, $from = '-', $uniqueID = -1, $target = '-') {
    global $defPlayer;
    $deck = new Deck($defPlayer);
    $deck->BanishTop("Source-$this->cardID", banishedBy: $this->cardID, banisher:$this->controller);
        $deck->BanishTop("Source-$this->cardID", banishedBy: $this->cardID, banisher:$this->controller);
  }
}

class double_trouble_red extends Card {
  function __construct($controller) {
    $this->cardID = "double_trouble_red";
    $this->controller = $controller;
    $this->baseCard = new double_trouble($this->cardID, $this->controller);
  }
}


class double_trouble_yellow extends Card {
  function __construct($controller) {
    $this->cardID = "double_trouble_yellow";
    $this->controller = $controller;
    $this->baseCard = new double_trouble($this->cardID, $this->controller);
  }
}

class double_trouble_blue extends Card {
  function __construct($controller) {
    $this->cardID = "double_trouble_blue";
    $this->controller = $controller;
    $this->baseCard = new double_trouble($this->cardID, $this->controller);
  }
}


// class droplet_blue extends Card {

//   function __construct($controller) {
//     $this->cardID = "droplet_blue";
//     $this->controller = $controller;
//     }

//   function PlayAbility($from, $resourcesPaid, $target = '-', $additionalCosts = '-', $uniqueID = '-1', $layerIndex = -1) {
//     return "";
//   }
// }


// class dust_from_stillwater_shrine_red extends Card {

//   function __construct($controller) {
//     $this->cardID = "dust_from_stillwater_shrine_red";
//     $this->controller = $controller;
//     }

//   function PlayAbility($from, $resourcesPaid, $target = '-', $additionalCosts = '-', $uniqueID = '-1', $layerIndex = -1) {
//     return "";
//   }
// }


// class eloquent_eulogy_red extends Card {

//   function __construct($controller) {
//     $this->cardID = "eloquent_eulogy_red";
//     $this->controller = $controller;
//     }

//   function PlayAbility($from, $resourcesPaid, $target = '-', $additionalCosts = '-', $uniqueID = '-1', $layerIndex = -1) {
//     return "";
//   }
// }


// class emissary_of_moon_red extends Card {

//   function __construct($controller) {
//     $this->cardID = "emissary_of_moon_red";
//     $this->controller = $controller;
//     }

//   function PlayAbility($from, $resourcesPaid, $target = '-', $additionalCosts = '-', $uniqueID = '-1', $layerIndex = -1) {
//     return "";
//   }
// }


// class emissary_of_tides_red extends Card {

//   function __construct($controller) {
//     $this->cardID = "emissary_of_tides_red";
//     $this->controller = $controller;
//     }

//   function PlayAbility($from, $resourcesPaid, $target = '-', $additionalCosts = '-', $uniqueID = '-1', $layerIndex = -1) {
//     return "";
//   }
// }


// class emissary_of_wind_red extends Card {

//   function __construct($controller) {
//     $this->cardID = "emissary_of_wind_red";
//     $this->controller = $controller;
//     }

//   function PlayAbility($from, $resourcesPaid, $target = '-', $additionalCosts = '-', $uniqueID = '-1', $layerIndex = -1) {
//     return "";
//   }
// }


// class enigma extends Card {

//   function __construct($controller) {
//     $this->cardID = "enigma";
//     $this->controller = $controller;
//     }

//   function PlayAbility($from, $resourcesPaid, $target = '-', $additionalCosts = '-', $uniqueID = '-1', $layerIndex = -1) {
//     return "";
//   }
// }


// class enigma_ledger_of_ancestry extends Card {

//   function __construct($controller) {
//     $this->cardID = "enigma_ledger_of_ancestry";
//     $this->controller = $controller;
//     }

//   function PlayAbility($from, $resourcesPaid, $target = '-', $additionalCosts = '-', $uniqueID = '-1', $layerIndex = -1) {
//     return "";
//   }
// }


// class enigma_new_moon extends Card {

//   function __construct($controller) {
//     $this->cardID = "enigma_new_moon";
//     $this->controller = $controller;
//     }

//   function PlayAbility($from, $resourcesPaid, $target = '-', $additionalCosts = '-', $uniqueID = '-1', $layerIndex = -1) {
//     return "";
//   }
// }


// class essence_of_ancestry_body_red extends Card {

//   function __construct($controller) {
//     $this->cardID = "essence_of_ancestry_body_red";
//     $this->controller = $controller;
//     }

//   function PlayAbility($from, $resourcesPaid, $target = '-', $additionalCosts = '-', $uniqueID = '-1', $layerIndex = -1) {
//     return "";
//   }
// }


// class essence_of_ancestry_mind_blue extends Card {

//   function __construct($controller) {
//     $this->cardID = "essence_of_ancestry_mind_blue";
//     $this->controller = $controller;
//     }

//   function PlayAbility($from, $resourcesPaid, $target = '-', $additionalCosts = '-', $uniqueID = '-1', $layerIndex = -1) {
//     return "";
//   }
// }


// class essence_of_ancestry_soul_yellow extends Card {

//   function __construct($controller) {
//     $this->cardID = "essence_of_ancestry_soul_yellow";
//     $this->controller = $controller;
//     }

//   function PlayAbility($from, $resourcesPaid, $target = '-', $additionalCosts = '-', $uniqueID = '-1', $layerIndex = -1) {
//     return "";
//   }
// }


// class evasive_leap_red extends Card {

//   function __construct($controller) {
//     $this->cardID = "evasive_leap_red";
//     $this->controller = $controller;
//     }

//   function PlayAbility($from, $resourcesPaid, $target = '-', $additionalCosts = '-', $uniqueID = '-1', $layerIndex = -1) {
//     return "";
//   }
// }


// class evasive_leap_yellow extends Card {

//   function __construct($controller) {
//     $this->cardID = "evasive_leap_yellow";
//     $this->controller = $controller;
//     }

//   function PlayAbility($from, $resourcesPaid, $target = '-', $additionalCosts = '-', $uniqueID = '-1', $layerIndex = -1) {
//     return "";
//   }
// }


// class evasive_leap_blue extends Card {

//   function __construct($controller) {
//     $this->cardID = "evasive_leap_blue";
//     $this->controller = $controller;
//     }

//   function PlayAbility($from, $resourcesPaid, $target = '-', $additionalCosts = '-', $uniqueID = '-1', $layerIndex = -1) {
//     return "";
//   }
// }


// class evo_heartdrive_blue extends Card {

//   function __construct($controller) {
//     $this->cardID = "evo_heartdrive_blue";
//     $this->controller = $controller;
//     }

//   function PlayAbility($from, $resourcesPaid, $target = '-', $additionalCosts = '-', $uniqueID = '-1', $layerIndex = -1) {
//     return "";
//   }
// }


// class evo_recall_blue extends Card {

//   function __construct($controller) {
//     $this->cardID = "evo_recall_blue";
//     $this->controller = $controller;
//     }

//   function PlayAbility($from, $resourcesPaid, $target = '-', $additionalCosts = '-', $uniqueID = '-1', $layerIndex = -1) {
//     return "";
//   }
// }


class evo_shortcircuit_blue extends Card {
  function __construct($controller) {
    $this->cardID = "evo_shortcircuit_blue";
    $this->controller = $controller;
  }

  function PlayAbility($from, $resourcesPaid, $target = '-', $additionalCosts = '-', $uniqueID = '-1', $layerIndex = -1) {
    return "";
  }

  function EquipAbilities() {
    SetArcaneTarget($this->controller, $this->cardID, "any");
    Await($this->controller, "AddTrigger", lastResultName:"target", cardID:$this->cardID, final:true);
  }

  function ProcessTrigger($uniqueID, $target = '-', $additionalCosts = '-', $from = '-') {
    $toCardID = "$this->cardID " . "_equip";
    $target = CleanTargetToIndex($this->controller, $target);
    AddDecisionQueue("PASSPARAMETER", $this->controller, $target);
    AddDecisionQueue("MZDAMAGE", $this->controller, "1,DAMAGE,$toCardID", 1);
  }

  function ArcaneBarrier($index) {
    return 1;
  }
}

class evo_shortcircuit_blue_equip extends Card {
  private $origCard;
  function __construct($controller) {
    $this->cardID = "evo_shortcircuit_blue";
    $this->controller = $controller;
    $this->origCard = new evo_shortcircuit_blue($this->controller);
  }

  function PlayAbility($from, $resourcesPaid, $target = '-', $additionalCosts = '-', $uniqueID = '-1', $layerIndex = -1) {
    return "";
  }

  function EquipAbilities() {
    $this->origCard->EquipAbilities();
  }

  function ProcessTrigger($uniqueID, $target = '-', $additionalCosts = '-', $from = '-') {
    $this->origCard->ProcessTrigger($uniqueID, $target, $additionalCosts, $from);
  }

  function ArcaneBarrier($index) {
    return $this->origCard->ArcaneBarrier($index);
  }
}

class evo_speedslip extends BaseCard {
	function SpecialBlock() {
		return 0;
	}

	function PlayAbility($from, $resourcesPaid, $target = '-', $additionalCosts = '-', $uniqueID = '-1', $layerIndex = -1) {
    return "";
  }

	function EquipAbilities() {
		AddCurrentTurnEffectNextAttack("evo_speedslip_blue", $this->controller);
	}

	function EffectNeedsAttaching($effectIndex) {
		return true;
	}

	function AssignEffectToCard($cardID, $effectIndex, $from, $uniqueID) {
    $Effect = new CurrentEffect($effectIndex);
    if (TypeContains($cardID, "AA"))
      $Effect->ApplyToUniqueID($uniqueID);
  }
}

class evo_speedslip_blue extends Card {
  function __construct($controller) {
    $this->cardID = "evo_speedslip_blue";
    $this->controller = $controller;
		$this->baseCard = new evo_speedslip($this->cardID, $this->controller);
  }
}

class evo_speedslip_blue_equip extends Card {
  function __construct($controller) {
    $this->cardID = "evo_speedslip_blue_equip";
    $this->controller = $controller;
		$this->baseCard = new evo_speedslip($this->cardID, $this->controller);
  }
}


// class fact_finding_mission_red extends Card {

//   function __construct($controller) {
//     $this->cardID = "fact_finding_mission_red";
//     $this->controller = $controller;
//     }

//   function PlayAbility($from, $resourcesPaid, $target = '-', $additionalCosts = '-', $uniqueID = '-1', $layerIndex = -1) {
//     return "";
//   }
// }


// class fact_finding_mission_yellow extends Card {

//   function __construct($controller) {
//     $this->cardID = "fact_finding_mission_yellow";
//     $this->controller = $controller;
//     }

//   function PlayAbility($from, $resourcesPaid, $target = '-', $additionalCosts = '-', $uniqueID = '-1', $layerIndex = -1) {
//     return "";
//   }
// }


// class fact_finding_mission_blue extends Card {

//   function __construct($controller) {
//     $this->cardID = "fact_finding_mission_blue";
//     $this->controller = $controller;
//     }

//   function PlayAbility($from, $resourcesPaid, $target = '-', $additionalCosts = '-', $uniqueID = '-1', $layerIndex = -1) {
//     return "";
//   }
// }


// class fang_strike extends Card {

//   function __construct($controller) {
//     $this->cardID = "fang_strike";
//     $this->controller = $controller;
//     }

//   function PlayAbility($from, $resourcesPaid, $target = '-', $additionalCosts = '-', $uniqueID = '-1', $layerIndex = -1) {
//     return "";
//   }
// }


// class first_tenet_of_chi_moon_blue extends Card {

//   function __construct($controller) {
//     $this->cardID = "first_tenet_of_chi_moon_blue";
//     $this->controller = $controller;
//     }

//   function PlayAbility($from, $resourcesPaid, $target = '-', $additionalCosts = '-', $uniqueID = '-1', $layerIndex = -1) {
//     return "";
//   }
// }


// class first_tenet_of_chi_tide_blue extends Card {

//   function __construct($controller) {
//     $this->cardID = "first_tenet_of_chi_tide_blue";
//     $this->controller = $controller;
//     }

//   function PlayAbility($from, $resourcesPaid, $target = '-', $additionalCosts = '-', $uniqueID = '-1', $layerIndex = -1) {
//     return "";
//   }
// }


// class first_tenet_of_chi_wind_blue extends Card {

//   function __construct($controller) {
//     $this->cardID = "first_tenet_of_chi_wind_blue";
//     $this->controller = $controller;
//     }

//   function PlayAbility($from, $resourcesPaid, $target = '-', $additionalCosts = '-', $uniqueID = '-1', $layerIndex = -1) {
//     return "";
//   }
// }


// class gorgons_gaze_yellow extends Card {

//   function __construct($controller) {
//     $this->cardID = "gorgons_gaze_yellow";
//     $this->controller = $controller;
//     }

//   function PlayAbility($from, $resourcesPaid, $target = '-', $additionalCosts = '-', $uniqueID = '-1', $layerIndex = -1) {
//     return "";
//   }
// }

class gravekeeping extends BaseCard {
  function PlayAbility($from, $resourcesPaid, $target = '-', $additionalCosts = '-', $uniqueID = '-1', $layerIndex = -1) {
    if (IsHeroAttackTarget())
      AddLayer("TRIGGER", $this->controller, $this->cardID, "-", "ATTACKTRIGGER");
    return "";
  }

  function ProcessAttackTrigger($target, $uniqueID) {
    Await($this->controller, "MultiZoneIndices", search:"THEIRDISCARD", subsequent:0);
    Await($this->controller, "ChooseMultiZone", may:true, context:"Banish a card from your opponent's graveyard");
    Await($this->controller, "MZRemoveAndBanish", banisher:$this->controller, final:true);
  }
}

class gravekeeping_red extends Card {
  function __construct($controller) {
    $this->cardID = "gravekeeping_red";
    $this->controller = $controller;
    $this->baseCard = new gravekeeping($this->cardID, $this->controller);
  }
}

class gravekeeping_yellow extends Card {
  function __construct($controller) {
    $this->cardID = "gravekeeping_yellow";
    $this->controller = $controller;
    $this->baseCard = new gravekeeping($this->cardID, $this->controller);
  }
}

class gravekeeping_blue extends Card {
  function __construct($controller) {
    $this->cardID = "gravekeeping_blue";
    $this->controller = $controller;
    $this->baseCard = new gravekeeping($this->cardID, $this->controller);
  }
}


// class harmony_of_the_hunt_red extends Card {

//   function __construct($controller) {
//     $this->cardID = "harmony_of_the_hunt_red";
//     $this->controller = $controller;
//     }

//   function PlayAbility($from, $resourcesPaid, $target = '-', $additionalCosts = '-', $uniqueID = '-1', $layerIndex = -1) {
//     return "";
//   }
// }


// class harmony_of_the_hunt_yellow extends Card {

//   function __construct($controller) {
//     $this->cardID = "harmony_of_the_hunt_yellow";
//     $this->controller = $controller;
//     }

//   function PlayAbility($from, $resourcesPaid, $target = '-', $additionalCosts = '-', $uniqueID = '-1', $layerIndex = -1) {
//     return "";
//   }
// }


// class harmony_of_the_hunt_blue extends Card {

//   function __construct($controller) {
//     $this->cardID = "harmony_of_the_hunt_blue";
//     $this->controller = $controller;
//     }

//   function PlayAbility($from, $resourcesPaid, $target = '-', $additionalCosts = '-', $uniqueID = '-1', $layerIndex = -1) {
//     return "";
//   }
// }


// class haunting_specter_red extends Card {

//   function __construct($controller) {
//     $this->cardID = "haunting_specter_red";
//     $this->controller = $controller;
//     }

//   function PlayAbility($from, $resourcesPaid, $target = '-', $additionalCosts = '-', $uniqueID = '-1', $layerIndex = -1) {
//     return "";
//   }
// }


// class haunting_specter_yellow extends Card {

//   function __construct($controller) {
//     $this->cardID = "haunting_specter_yellow";
//     $this->controller = $controller;
//     }

//   function PlayAbility($from, $resourcesPaid, $target = '-', $additionalCosts = '-', $uniqueID = '-1', $layerIndex = -1) {
//     return "";
//   }
// }


// class haunting_specter_blue extends Card {

//   function __construct($controller) {
//     $this->cardID = "haunting_specter_blue";
//     $this->controller = $controller;
//     }

//   function PlayAbility($from, $resourcesPaid, $target = '-', $additionalCosts = '-', $uniqueID = '-1', $layerIndex = -1) {
//     return "";
//   }
// }


// class haze_shelter_red extends Card {

//   function __construct($controller) {
//     $this->cardID = "haze_shelter_red";
//     $this->controller = $controller;
//     }

//   function PlayAbility($from, $resourcesPaid, $target = '-', $additionalCosts = '-', $uniqueID = '-1', $layerIndex = -1) {
//     return "";
//   }
// }


// class haze_shelter_yellow extends Card {

//   function __construct($controller) {
//     $this->cardID = "haze_shelter_yellow";
//     $this->controller = $controller;
//     }

//   function PlayAbility($from, $resourcesPaid, $target = '-', $additionalCosts = '-', $uniqueID = '-1', $layerIndex = -1) {
//     return "";
//   }
// }


// class haze_shelter_blue extends Card {

//   function __construct($controller) {
//     $this->cardID = "haze_shelter_blue";
//     $this->controller = $controller;
//     }

//   function PlayAbility($from, $resourcesPaid, $target = '-', $additionalCosts = '-', $uniqueID = '-1', $layerIndex = -1) {
//     return "";
//   }
// }


// class heirloom_of_rabbit_hide extends Card {

//   function __construct($controller) {
//     $this->cardID = "heirloom_of_rabbit_hide";
//     $this->controller = $controller;
//     }

//   function PlayAbility($from, $resourcesPaid, $target = '-', $additionalCosts = '-', $uniqueID = '-1', $layerIndex = -1) {
//     return "";
//   }
// }


// class heirloom_of_snake_hide extends Card {

//   function __construct($controller) {
//     $this->cardID = "heirloom_of_snake_hide";
//     $this->controller = $controller;
//     }

//   function PlayAbility($from, $resourcesPaid, $target = '-', $additionalCosts = '-', $uniqueID = '-1', $layerIndex = -1) {
//     return "";
//   }
// }


// class heirloom_of_tiger_hide extends Card {

//   function __construct($controller) {
//     $this->cardID = "heirloom_of_tiger_hide";
//     $this->controller = $controller;
//     }

//   function PlayAbility($from, $resourcesPaid, $target = '-', $additionalCosts = '-', $uniqueID = '-1', $layerIndex = -1) {
//     return "";
//   }
// }


// class hiss_red extends Card {

//   function __construct($controller) {
//     $this->cardID = "hiss_red";
//     $this->controller = $controller;
//     }

//   function PlayAbility($from, $resourcesPaid, $target = '-', $additionalCosts = '-', $uniqueID = '-1', $layerIndex = -1) {
//     return "";
//   }
// }


// class hiss_yellow extends Card {

//   function __construct($controller) {
//     $this->cardID = "hiss_yellow";
//     $this->controller = $controller;
//     }

//   function PlayAbility($from, $resourcesPaid, $target = '-', $additionalCosts = '-', $uniqueID = '-1', $layerIndex = -1) {
//     return "";
//   }
// }


// class hiss_blue extends Card {

//   function __construct($controller) {
//     $this->cardID = "hiss_blue";
//     $this->controller = $controller;
//     }

//   function PlayAbility($from, $resourcesPaid, $target = '-', $additionalCosts = '-', $uniqueID = '-1', $layerIndex = -1) {
//     return "";
//   }
// }


// class homage_to_ancestors_blue extends Card {

//   function __construct($controller) {
//     $this->cardID = "homage_to_ancestors_blue";
//     $this->controller = $controller;
//     }

//   function PlayAbility($from, $resourcesPaid, $target = '-', $additionalCosts = '-', $uniqueID = '-1', $layerIndex = -1) {
//     return "";
//   }
// }


// class impulsive_desire_red extends Card {

//   function __construct($controller) {
//     $this->cardID = "impulsive_desire_red";
//     $this->controller = $controller;
//     }

//   function PlayAbility($from, $resourcesPaid, $target = '-', $additionalCosts = '-', $uniqueID = '-1', $layerIndex = -1) {
//     return "";
//   }
// }


// class impulsive_desire_yellow extends Card {

//   function __construct($controller) {
//     $this->cardID = "impulsive_desire_yellow";
//     $this->controller = $controller;
//     }

//   function PlayAbility($from, $resourcesPaid, $target = '-', $additionalCosts = '-', $uniqueID = '-1', $layerIndex = -1) {
//     return "";
//   }
// }


// class impulsive_desire_blue extends Card {

//   function __construct($controller) {
//     $this->cardID = "impulsive_desire_blue";
//     $this->controller = $controller;
//     }

//   function PlayAbility($from, $resourcesPaid, $target = '-', $additionalCosts = '-', $uniqueID = '-1', $layerIndex = -1) {
//     return "";
//   }
// }


// class inner_chi_blue extends Card {

//   function __construct($controller) {
//     $this->cardID = "inner_chi_blue";
//     $this->controller = $controller;
//     }

//   function PlayAbility($from, $resourcesPaid, $target = '-', $additionalCosts = '-', $uniqueID = '-1', $layerIndex = -1) {
//     return "";
//   }
// }


// class intimate_inducement_red extends Card {

//   function __construct($controller) {
//     $this->cardID = "intimate_inducement_red";
//     $this->controller = $controller;
//     }

//   function PlayAbility($from, $resourcesPaid, $target = '-', $additionalCosts = '-', $uniqueID = '-1', $layerIndex = -1) {
//     return "";
//   }
// }


// class intimate_inducement_yellow extends Card {

//   function __construct($controller) {
//     $this->cardID = "intimate_inducement_yellow";
//     $this->controller = $controller;
//     }

//   function PlayAbility($from, $resourcesPaid, $target = '-', $additionalCosts = '-', $uniqueID = '-1', $layerIndex = -1) {
//     return "";
//   }
// }


// class intimate_inducement_blue extends Card {

//   function __construct($controller) {
//     $this->cardID = "intimate_inducement_blue";
//     $this->controller = $controller;
//     }

//   function PlayAbility($from, $resourcesPaid, $target = '-', $additionalCosts = '-', $uniqueID = '-1', $layerIndex = -1) {
//     return "";
//   }
// }


// class just_a_nick_red extends Card {

//   function __construct($controller) {
//     $this->cardID = "just_a_nick_red";
//     $this->controller = $controller;
//     }

//   function PlayAbility($from, $resourcesPaid, $target = '-', $additionalCosts = '-', $uniqueID = '-1', $layerIndex = -1) {
//     return "";
//   }
// }


// class kindle_red extends Card {

//   function __construct($controller) {
//     $this->cardID = "kindle_red";
//     $this->controller = $controller;
//     }

//   function PlayAbility($from, $resourcesPaid, $target = '-', $additionalCosts = '-', $uniqueID = '-1', $layerIndex = -1) {
//     return "";
//   }
// }


// class koi_blessed_kimono extends Card {

//   function __construct($controller) {
//     $this->cardID = "koi_blessed_kimono";
//     $this->controller = $controller;
//     }

//   function PlayAbility($from, $resourcesPaid, $target = '-', $additionalCosts = '-', $uniqueID = '-1', $layerIndex = -1) {
//     return "";
//   }
// }


// class levels_of_enlightenment_blue extends Card {

//   function __construct($controller) {
//     $this->cardID = "levels_of_enlightenment_blue";
//     $this->controller = $controller;
//     }

//   function PlayAbility($from, $resourcesPaid, $target = '-', $additionalCosts = '-', $uniqueID = '-1', $layerIndex = -1) {
//     return "";
//   }
// }


// class longdraw_half_glove extends Card {

//   function __construct($controller) {
//     $this->cardID = "longdraw_half_glove";
//     $this->controller = $controller;
//     }

//   function PlayAbility($from, $resourcesPaid, $target = '-', $additionalCosts = '-', $uniqueID = '-1', $layerIndex = -1) {
//     return "";
//   }
// }


// class manifestation_of_miragai_blue extends Card {

//   function __construct($controller) {
//     $this->cardID = "manifestation_of_miragai_blue";
//     $this->controller = $controller;
//     }

//   function PlayAbility($from, $resourcesPaid, $target = '-', $additionalCosts = '-', $uniqueID = '-1', $layerIndex = -1) {
//     return "";
//   }
// }


// class mask_of_recurring_nightmares extends Card {

//   function __construct($controller) {
//     $this->cardID = "mask_of_recurring_nightmares";
//     $this->controller = $controller;
//     }

//   function PlayAbility($from, $resourcesPaid, $target = '-', $additionalCosts = '-', $uniqueID = '-1', $layerIndex = -1) {
//     return "";
//   }
// }


// class mask_of_wizened_whiskers extends Card {

//   function __construct($controller) {
//     $this->cardID = "mask_of_wizened_whiskers";
//     $this->controller = $controller;
//     }

//   function PlayAbility($from, $resourcesPaid, $target = '-', $additionalCosts = '-', $uniqueID = '-1', $layerIndex = -1) {
//     return "";
//   }
// }


// class maul_yellow extends Card {

//   function __construct($controller) {
//     $this->cardID = "maul_yellow";
//     $this->controller = $controller;
//     }

//   function PlayAbility($from, $resourcesPaid, $target = '-', $additionalCosts = '-', $uniqueID = '-1', $layerIndex = -1) {
//     return "";
//   }
// }


// class meridian_pathway extends Card {

//   function __construct($controller) {
//     $this->cardID = "meridian_pathway";
//     $this->controller = $controller;
//     }

//   function PlayAbility($from, $resourcesPaid, $target = '-', $additionalCosts = '-', $uniqueID = '-1', $layerIndex = -1) {
//     return "";
//   }
// }


// class minds_desire_red extends Card {

//   function __construct($controller) {
//     $this->cardID = "minds_desire_red";
//     $this->controller = $controller;
//     }

//   function PlayAbility($from, $resourcesPaid, $target = '-', $additionalCosts = '-', $uniqueID = '-1', $layerIndex = -1) {
//     return "";
//   }
// }


// class minds_desire_yellow extends Card {

//   function __construct($controller) {
//     $this->cardID = "minds_desire_yellow";
//     $this->controller = $controller;
//     }

//   function PlayAbility($from, $resourcesPaid, $target = '-', $additionalCosts = '-', $uniqueID = '-1', $layerIndex = -1) {
//     return "";
//   }
// }


// class minds_desire_blue extends Card {

//   function __construct($controller) {
//     $this->cardID = "minds_desire_blue";
//     $this->controller = $controller;
//     }

//   function PlayAbility($from, $resourcesPaid, $target = '-', $additionalCosts = '-', $uniqueID = '-1', $layerIndex = -1) {
//     return "";
//   }
// }


// class mistcloak_gully extends Card {

//   function __construct($controller) {
//     $this->cardID = "mistcloak_gully";
//     $this->controller = $controller;
//     }

//   function PlayAbility($from, $resourcesPaid, $target = '-', $additionalCosts = '-', $uniqueID = '-1', $layerIndex = -1) {
//     return "";
//   }
// }


// class moon_chakra_red extends Card {

//   function __construct($controller) {
//     $this->cardID = "moon_chakra_red";
//     $this->controller = $controller;
//     }

//   function PlayAbility($from, $resourcesPaid, $target = '-', $additionalCosts = '-', $uniqueID = '-1', $layerIndex = -1) {
//     return "";
//   }
// }


// class moon_chakra_yellow extends Card {

//   function __construct($controller) {
//     $this->cardID = "moon_chakra_yellow";
//     $this->controller = $controller;
//     }

//   function PlayAbility($from, $resourcesPaid, $target = '-', $additionalCosts = '-', $uniqueID = '-1', $layerIndex = -1) {
//     return "";
//   }
// }


// class moon_chakra_blue extends Card {

//   function __construct($controller) {
//     $this->cardID = "moon_chakra_blue";
//     $this->controller = $controller;
//     }

//   function PlayAbility($from, $resourcesPaid, $target = '-', $additionalCosts = '-', $uniqueID = '-1', $layerIndex = -1) {
//     return "";
//   }
// }


// class murky_water_red extends Card {

//   function __construct($controller) {
//     $this->cardID = "murky_water_red";
//     $this->controller = $controller;
//     }

//   function PlayAbility($from, $resourcesPaid, $target = '-', $additionalCosts = '-', $uniqueID = '-1', $layerIndex = -1) {
//     return "";
//   }
// }


// class nuu extends Card {

//   function __construct($controller) {
//     $this->cardID = "nuu";
//     $this->controller = $controller;
//     }

//   function PlayAbility($from, $resourcesPaid, $target = '-', $additionalCosts = '-', $uniqueID = '-1', $layerIndex = -1) {
//     return "";
//   }
// }


// class nuu_alluring_desire extends Card {

//   function __construct($controller) {
//     $this->cardID = "nuu_alluring_desire";
//     $this->controller = $controller;
//     }

//   function PlayAbility($from, $resourcesPaid, $target = '-', $additionalCosts = '-', $uniqueID = '-1', $layerIndex = -1) {
//     return "";
//   }
// }


// class orihon_of_mystic_tenets_blue extends Card {

//   function __construct($controller) {
//     $this->cardID = "orihon_of_mystic_tenets_blue";
//     $this->controller = $controller;
//     }

//   function PlayAbility($from, $resourcesPaid, $target = '-', $additionalCosts = '-', $uniqueID = '-1', $layerIndex = -1) {
//     return "";
//   }
// }


// class pass_over_blue extends Card {

//   function __construct($controller) {
//     $this->cardID = "pass_over_blue";
//     $this->controller = $controller;
//     }

//   function PlayAbility($from, $resourcesPaid, $target = '-', $additionalCosts = '-', $uniqueID = '-1', $layerIndex = -1) {
//     return "";
//   }
// }


// class path_well_traveled_blue extends Card {

//   function __construct($controller) {
//     $this->cardID = "path_well_traveled_blue";
//     $this->controller = $controller;
//     }

//   function PlayAbility($from, $resourcesPaid, $target = '-', $additionalCosts = '-', $uniqueID = '-1', $layerIndex = -1) {
//     return "";
//   }
// }


// class persuasive_prognosis_blue extends Card {

//   function __construct($controller) {
//     $this->cardID = "persuasive_prognosis_blue";
//     $this->controller = $controller;
//     }

//   function PlayAbility($from, $resourcesPaid, $target = '-', $additionalCosts = '-', $uniqueID = '-1', $layerIndex = -1) {
//     return "";
//   }
// }


// class pick_to_pieces_red extends Card {

//   function __construct($controller) {
//     $this->cardID = "pick_to_pieces_red";
//     $this->controller = $controller;
//     }

//   function PlayAbility($from, $resourcesPaid, $target = '-', $additionalCosts = '-', $uniqueID = '-1', $layerIndex = -1) {
//     return "";
//   }
// }


// class pick_to_pieces_yellow extends Card {

//   function __construct($controller) {
//     $this->cardID = "pick_to_pieces_yellow";
//     $this->controller = $controller;
//     }

//   function PlayAbility($from, $resourcesPaid, $target = '-', $additionalCosts = '-', $uniqueID = '-1', $layerIndex = -1) {
//     return "";
//   }
// }


// class pick_to_pieces_blue extends Card {

//   function __construct($controller) {
//     $this->cardID = "pick_to_pieces_blue";
//     $this->controller = $controller;
//     }

//   function PlayAbility($from, $resourcesPaid, $target = '-', $additionalCosts = '-', $uniqueID = '-1', $layerIndex = -1) {
//     return "";
//   }
// }


// class preserve_tradition_blue extends Card {

//   function __construct($controller) {
//     $this->cardID = "preserve_tradition_blue";
//     $this->controller = $controller;
//     }

//   function PlayAbility($from, $resourcesPaid, $target = '-', $additionalCosts = '-', $uniqueID = '-1', $layerIndex = -1) {
//     return "";
//   }
// }


class prismatic_leyline_yellow extends Card {

  function __construct($controller) {
    $this->cardID = "prismatic_leyline_yellow";
    $this->controller = $controller;
  }

  function PlayAbility($from, $resourcesPaid, $target = '-', $additionalCosts = '-', $uniqueID = '-1', $layerIndex = -1) {
    AddCurrentTurnEffect("$this->cardID-RED", $this->controller);
    AddCurrentTurnEffect("$this->cardID-YELLOW", $this->controller);
    AddCurrentTurnEffect("$this->cardID-BLUE", $this->controller);
    return "";
  }

  function EffectPowerModifier($param, $attached = false) {
    return match($param) {
      "RED" => 1,
      "YELLOW" => 2,
      "BLUE" => 3,
      default => 0
    };
  }

  function CombatEffectActive($parameter = '-', $defendingCard = '', $flicked = false) {
    global $CombatChain;
    $color = match($parameter) {
      "RED" => 1,
      "YELLOW" => 2,
      "BLUE" => 3,
      default => 0
    };
    return ColorContains($CombatChain->AttackCard()->ID(), $color, $this->controller);
  }

  function IsLayerContinuousBuff() {
    return true;
  }
}


// class rage_specter_blue extends Card {

//   function __construct($controller) {
//     $this->cardID = "rage_specter_blue";
//     $this->controller = $controller;
//     }

//   function PlayAbility($from, $resourcesPaid, $target = '-', $additionalCosts = '-', $uniqueID = '-1', $layerIndex = -1) {
//     return "";
//   }
// }


class restless_coalescence_yellow extends Card {

    function __construct($controller) {
    $this->cardID = "restless_coalescence_yellow";
    $this->controller = $controller;
  }

  function PlayAbility($from, $resourcesPaid, $target = '-', $additionalCosts = '-', $uniqueID = '-1', $layerIndex = -1) {
    global $CS_PlayIndex;
    $index = GetClassState($this->controller, $CS_PlayIndex);
    $auras = GetAuras($this->controller);
    $abilityType = GetResolvedAbilityType($this->cardID, $from);
    if ($from != "PLAY") {
      $count = CountAuraPowerCounters($this->controller) + 10; //+10 is an arbitrary number to keep the loop going until the player pass
      for ($i = 0; $i < $count; $i++) {
        AddDecisionQueue("MULTIZONEINDICES", $this->controller, "MYAURAS:hasPowerCounters=true", 1);
        AddDecisionQueue("SETDQCONTEXT", $this->controller, "Choose an aura to remove a -1 Power Counter (or pass)", 1);
        AddDecisionQueue("MAYCHOOSEMULTIZONE", $this->controller, "<-", 1);
        AddDecisionQueue("MZOP", $this->controller, "TRANSFERPOWERCOUNTER", 1);
      }
      $auraCount = count($auras);
      $auraPieces = AuraPieces();
      $lastAuraUID = $auraCount >= $auraPieces ? $auras[$auraCount - $auraPieces + 6] : "";
      AddCurrentTurnEffect($this->cardID, $this->controller, $from, $lastAuraUID);
      return "";
    }
    if ($abilityType != "I") return "";

    $paidEffectIndex = -1;
    if (isset($auras[$index + 6])) {
      $paidEffectIndex = SearchCurrentTurnEffectsForUniqueID($auras[$index + 6] . "-PAID");
    }
    if ($paidEffectIndex == -1) $paidEffectIndex = SearchCurrentTurnEffectsForPartialId("PAID");
    if ($paidEffectIndex != -1) {
      PlayAura("spectral_shield", $this->controller);
      RemoveCurrentTurnEffect($paidEffectIndex);
    } else {
      WriteLog("You do not have the counters to pay for " . CardLink($this->cardID) . " ability.", highlight: true);
    }
    return "";
  }

  function StartTurnAbility($index) {
    $AuraCard = new AuraCard($index, $this->controller);
    AddCurrentTurnEffect($this->cardID, $this->controller, "PLAY", $AuraCard->UniqueID());
  }

  function OppStartTurnAbility($index) {
    $AuraCard = new AuraCard($index, $this->controller);
    AddCurrentTurnEffect($this->cardID, $this->controller, "PLAY", $AuraCard->UniqueID());
  }

  function PayAdditionalCosts($from, $index = '-') {
    if ($from == "PLAY") {
      $AuraCard = new AuraCard($index, $this->controller);
      $abilityType = GetResolvedAbilityType($this->cardID, $from, $this->controller);
      if ($abilityType == "I" && $from == "PLAY" && SearchCurrentTurnEffectsForUniqueID($AuraCard->UniqueID()) != -1) {
        $AuraCard->AddPowerCounters(-1);
        RemoveCurrentTurnEffect(SearchCurrentTurnEffectsForUniqueID($AuraCard->UniqueID()));
        AddCurrentTurnEffect($this->cardID, $this->controller, "", $AuraCard->UniqueID() . "-PAID");
      } elseif ($abilityType == "AA") {
        $AuraCard->SetStatus(1);
      }
    }
  }

  function AbilityCost() {
    // this isn't getting called right now
    $abilityType = GetResolvedAbilityType($this->cardID, "PLAY");
    if ($abilityType == "I") return 0;
      else return -1;
  }

  function AbilityType($index = -1, $from = '-') {
    return "I";
  }

  function GetAbilityTypes($index = -1, $from = '-') {
    global $mainPlayer;
    if ($from != "PLAY")
      return "";
    return "I,AA";
  }

  function GetAbilityNames($index = -1, $from = '-', $foundNullTime = false, $layerCount = 0, $facing = '-', $allNames = false) {
    global $CS_NumActionsPlayed;
    $AuraCard = new AuraCard($index, $this->controller);
    $names = "";
    $canAttack = CanAttack($this->cardID, "PLAY", $index, "MYAURA", type:"AA");
    if (($AuraCard->NumPowerCounters() ?? 0 > 0) && SearchCurrentTurnEffectsForUniqueID($AuraCard->UniqueID()) != -1) $names = "Instant";
    if (SearchCurrentTurnEffects("red_in_the_ledger_red", $this->controller) && GetClassState($this->controller, $CS_NumActionsPlayed) >= 1) {
      return $names;
    } else if ($canAttack) {
      $names != "" ? $names .= ",Attack" : $names = "-,Attack";
    }
    return $names;
  }

  function IsPlayRestricted(&$restriction, $from = '', $index = -1, $resolutionCheck = false) {
    global $mainPlayer, $turn, $actionPoints;
    if ($from == "PLAY") {
      $AuraCard = new AuraCard($index, $this->controller);
      //can it attack?
      if ($turn[0] == "M" && CanAttack($this->cardID, "PLAY", $index, "MYAURA", true) && $AuraCard->Status() == 2 && AuraAttackCosts($this->controller, $this->cardID) != -1) return false;
      //can it activate?
      if (SearchCurrentTurnEffectsForUniqueID($AuraCard->UniqueID()) != -1 && $AuraCard->NumPowerCounters() > 0) return false;
      if ($AuraCard->NumPowerCounters() <= 0 || SearchCurrentTurnEffectsForUniqueID($AuraCard->UniqueID()) == -1) return true;
    }
    return false;
  }

  function GoesOnCombatChain($phase, $from) {
    return GetResolvedAbilityType($this->cardID, $from) == "AA";
  }
}


// class rising_sun_setting_moon_blue extends Card {

//   function __construct($controller) {
//     $this->cardID = "rising_sun_setting_moon_blue";
//     $this->controller = $controller;
//     }

//   function PlayAbility($from, $resourcesPaid, $target = '-', $additionalCosts = '-', $uniqueID = '-1', $layerIndex = -1) {
//     return "";
//   }
// }


// class rising_tide_blue extends Card {

//   function __construct($controller) {
//     $this->cardID = "rising_tide_blue";
//     $this->controller = $controller;
//     }

//   function PlayAbility($from, $resourcesPaid, $target = '-', $additionalCosts = '-', $uniqueID = '-1', $layerIndex = -1) {
//     return "";
//   }
// }


// class rowdy_locals_blue extends Card {

//   function __construct($controller) {
//     $this->cardID = "rowdy_locals_blue";
//     $this->controller = $controller;
//     }

//   function PlayAbility($from, $resourcesPaid, $target = '-', $additionalCosts = '-', $uniqueID = '-1', $layerIndex = -1) {
//     return "";
//   }
// }


// class sacred_art_immortal_lunar_shrine_blue extends Card {

//   function __construct($controller) {
//     $this->cardID = "sacred_art_immortal_lunar_shrine_blue";
//     $this->controller = $controller;
//     }

//   function PlayAbility($from, $resourcesPaid, $target = '-', $additionalCosts = '-', $uniqueID = '-1', $layerIndex = -1) {
//     return "";
//   }
// }


// class sacred_art_jade_tiger_domain_blue extends Card {

//   function __construct($controller) {
//     $this->cardID = "sacred_art_jade_tiger_domain_blue";
//     $this->controller = $controller;
//     }

//   function PlayAbility($from, $resourcesPaid, $target = '-', $additionalCosts = '-', $uniqueID = '-1', $layerIndex = -1) {
//     return "";
//   }
// }


// class sacred_art_undercurrent_desires_blue extends Card {

//   function __construct($controller) {
//     $this->cardID = "sacred_art_undercurrent_desires_blue";
//     $this->controller = $controller;
//     }

//   function PlayAbility($from, $resourcesPaid, $target = '-', $additionalCosts = '-', $uniqueID = '-1', $layerIndex = -1) {
//     return "";
//   }
// }


// class second_tenet_of_chi_moon_blue extends Card {

//   function __construct($controller) {
//     $this->cardID = "second_tenet_of_chi_moon_blue";
//     $this->controller = $controller;
//     }

//   function PlayAbility($from, $resourcesPaid, $target = '-', $additionalCosts = '-', $uniqueID = '-1', $layerIndex = -1) {
//     return "";
//   }
// }


// class second_tenet_of_chi_tide_blue extends Card {

//   function __construct($controller) {
//     $this->cardID = "second_tenet_of_chi_tide_blue";
//     $this->controller = $controller;
//     }

//   function PlayAbility($from, $resourcesPaid, $target = '-', $additionalCosts = '-', $uniqueID = '-1', $layerIndex = -1) {
//     return "";
//   }
// }


// class second_tenet_of_chi_wind_blue extends Card {

//   function __construct($controller) {
//     $this->cardID = "second_tenet_of_chi_wind_blue";
//     $this->controller = $controller;
//     }

//   function PlayAbility($from, $resourcesPaid, $target = '-', $additionalCosts = '-', $uniqueID = '-1', $layerIndex = -1) {
//     return "";
//   }
// }


class shadowrealm_horror_red extends Card {

  function __construct($controller) {
    $this->cardID = "shadowrealm_horror_red";
    $this->controller = $controller;
  }

  function PlayAbility($from, $resourcesPaid, $target = '-', $additionalCosts = '-', $uniqueID = '-1', $layerIndex = -1) {
    return "";
  }

  function IsPlayRestricted(&$restriction, $from = '', $index = -1, $resolutionCheck = false) {
    return (new Discard($this->controller))->NumCards() < 3;
  }

  function PayAdditionalCosts($from, $index = '-') {
    $num6Banished = RandomBanish3GY($this->cardID, $this->cardID);
    if ($num6Banished > 0) AddCurrentTurnEffect("$this->cardID-BUFF", $this->controller);
    if ($num6Banished > 1) AddCurrentTurnEffect("$this->cardID-GOAGAIN", $this->controller);
  }

  function CombatEffectActive($parameter = '-', $defendingCard = '', $flicked = false) {
    return $parameter == "BUFF" || $parameter == "GOAGAIN";
  }

  function EffectPowerModifier($param, $attached = false) {
    return $param == "BUFF" ? 1 : 0;
  }

  function CurrentEffectGrantsGoAgain($param) {
    return $param == "GOAGAIN";
  }
}


// class shifting_winds_of_the_mystic_beast_blue extends Card {

//   function __construct($controller) {
//     $this->cardID = "shifting_winds_of_the_mystic_beast_blue";
//     $this->controller = $controller;
//     }

//   function PlayAbility($from, $resourcesPaid, $target = '-', $additionalCosts = '-', $uniqueID = '-1', $layerIndex = -1) {
//     return "";
//   }
// }


// class sigil_of_solitude_red extends Card {

//   function __construct($controller) {
//     $this->cardID = "sigil_of_solitude_red";
//     $this->controller = $controller;
//     }

//   function PlayAbility($from, $resourcesPaid, $target = '-', $additionalCosts = '-', $uniqueID = '-1', $layerIndex = -1) {
//     return "";
//   }
// }


// class sigil_of_solitude_yellow extends Card {

//   function __construct($controller) {
//     $this->cardID = "sigil_of_solitude_yellow";
//     $this->controller = $controller;
//     }

//   function PlayAbility($from, $resourcesPaid, $target = '-', $additionalCosts = '-', $uniqueID = '-1', $layerIndex = -1) {
//     return "";
//   }
// }


// class sigil_of_solitude_blue extends Card {

//   function __construct($controller) {
//     $this->cardID = "sigil_of_solitude_blue";
//     $this->controller = $controller;
//     }

//   function PlayAbility($from, $resourcesPaid, $target = '-', $additionalCosts = '-', $uniqueID = '-1', $layerIndex = -1) {
//     return "";
//   }
// }


// class single_minded_determination_red extends Card {

//   function __construct($controller) {
//     $this->cardID = "single_minded_determination_red";
//     $this->controller = $controller;
//     }

//   function PlayAbility($from, $resourcesPaid, $target = '-', $additionalCosts = '-', $uniqueID = '-1', $layerIndex = -1) {
//     return "";
//   }
// }


// class single_minded_determination_yellow extends Card {

//   function __construct($controller) {
//     $this->cardID = "single_minded_determination_yellow";
//     $this->controller = $controller;
//     }

//   function PlayAbility($from, $resourcesPaid, $target = '-', $additionalCosts = '-', $uniqueID = '-1', $layerIndex = -1) {
//     return "";
//   }
// }


// class single_minded_determination_blue extends Card {

//   function __construct($controller) {
//     $this->cardID = "single_minded_determination_blue";
//     $this->controller = $controller;
//     }

//   function PlayAbility($from, $resourcesPaid, $target = '-', $additionalCosts = '-', $uniqueID = '-1', $layerIndex = -1) {
//     return "";
//   }
// }


// class sirens_call_red extends Card {

//   function __construct($controller) {
//     $this->cardID = "sirens_call_red";
//     $this->controller = $controller;
//     }

//   function PlayAbility($from, $resourcesPaid, $target = '-', $additionalCosts = '-', $uniqueID = '-1', $layerIndex = -1) {
//     return "";
//   }
// }


// class skybody_keikoi extends Card {

//   function __construct($controller) {
//     $this->cardID = "skybody_keikoi";
//     $this->controller = $controller;
//     }

//   function PlayAbility($from, $resourcesPaid, $target = '-', $additionalCosts = '-', $uniqueID = '-1', $layerIndex = -1) {
//     return "";
//   }
// }


// class skycrest_keikoi extends Card {

//   function __construct($controller) {
//     $this->cardID = "skycrest_keikoi";
//     $this->controller = $controller;
//     }

//   function PlayAbility($from, $resourcesPaid, $target = '-', $additionalCosts = '-', $uniqueID = '-1', $layerIndex = -1) {
//     return "";
//   }
// }


// class skyhold_keikoi extends Card {

//   function __construct($controller) {
//     $this->cardID = "skyhold_keikoi";
//     $this->controller = $controller;
//     }

//   function PlayAbility($from, $resourcesPaid, $target = '-', $additionalCosts = '-', $uniqueID = '-1', $layerIndex = -1) {
//     return "";
//   }
// }


// class skywalker_keikoi extends Card {

//   function __construct($controller) {
//     $this->cardID = "skywalker_keikoi";
//     $this->controller = $controller;
//     }

//   function PlayAbility($from, $resourcesPaid, $target = '-', $additionalCosts = '-', $uniqueID = '-1', $layerIndex = -1) {
//     return "";
//   }
// }


// class slither extends Card {

//   function __construct($controller) {
//     $this->cardID = "slither";
//     $this->controller = $controller;
//     }

//   function PlayAbility($from, $resourcesPaid, $target = '-', $additionalCosts = '-', $uniqueID = '-1', $layerIndex = -1) {
//     return "";
//   }
// }


// class solitary_companion_red extends Card {

//   function __construct($controller) {
//     $this->cardID = "solitary_companion_red";
//     $this->controller = $controller;
//     }

//   function PlayAbility($from, $resourcesPaid, $target = '-', $additionalCosts = '-', $uniqueID = '-1', $layerIndex = -1) {
//     return "";
//   }
// }


// class solitary_companion_yellow extends Card {

//   function __construct($controller) {
//     $this->cardID = "solitary_companion_yellow";
//     $this->controller = $controller;
//     }

//   function PlayAbility($from, $resourcesPaid, $target = '-', $additionalCosts = '-', $uniqueID = '-1', $layerIndex = -1) {
//     return "";
//   }
// }


// class solitary_companion_blue extends Card {

//   function __construct($controller) {
//     $this->cardID = "solitary_companion_blue";
//     $this->controller = $controller;
//     }

//   function PlayAbility($from, $resourcesPaid, $target = '-', $additionalCosts = '-', $uniqueID = '-1', $layerIndex = -1) {
//     return "";
//   }
// }


// class spectral_manifestations_red extends Card {

//   function __construct($controller) {
//     $this->cardID = "spectral_manifestations_red";
//     $this->controller = $controller;
//     }

//   function PlayAbility($from, $resourcesPaid, $target = '-', $additionalCosts = '-', $uniqueID = '-1', $layerIndex = -1) {
//     return "";
//   }
// }


// class spectral_manifestations_yellow extends Card {

//   function __construct($controller) {
//     $this->cardID = "spectral_manifestations_yellow";
//     $this->controller = $controller;
//     }

//   function PlayAbility($from, $resourcesPaid, $target = '-', $additionalCosts = '-', $uniqueID = '-1', $layerIndex = -1) {
//     return "";
//   }
// }


// class spectral_manifestations_blue extends Card {

//   function __construct($controller) {
//     $this->cardID = "spectral_manifestations_blue";
//     $this->controller = $controller;
//     }

//   function PlayAbility($from, $resourcesPaid, $target = '-', $additionalCosts = '-', $uniqueID = '-1', $layerIndex = -1) {
//     return "";
//   }
// }


// class spillover_blue extends Card {

//   function __construct($controller) {
//     $this->cardID = "spillover_blue";
//     $this->controller = $controller;
//     }

//   function PlayAbility($from, $resourcesPaid, $target = '-', $additionalCosts = '-', $uniqueID = '-1', $layerIndex = -1) {
//     return "";
//   }
// }


// class stir_the_pot_blue extends Card {

//   function __construct($controller) {
//     $this->cardID = "stir_the_pot_blue";
//     $this->controller = $controller;
//     }

//   function PlayAbility($from, $resourcesPaid, $target = '-', $additionalCosts = '-', $uniqueID = '-1', $layerIndex = -1) {
//     return "";
//   }
// }


// class stonewall_gauntlet extends Card {

//   function __construct($controller) {
//     $this->cardID = "stonewall_gauntlet";
//     $this->controller = $controller;
//     }

//   function PlayAbility($from, $resourcesPaid, $target = '-', $additionalCosts = '-', $uniqueID = '-1', $layerIndex = -1) {
//     return "";
//   }
// }


// class stride_of_reprisal extends Card {

//   function __construct($controller) {
//     $this->cardID = "stride_of_reprisal";
//     $this->controller = $controller;
//     }

//   function PlayAbility($from, $resourcesPaid, $target = '-', $additionalCosts = '-', $uniqueID = '-1', $layerIndex = -1) {
//     return "";
//   }
// }


// class supercell_blue extends Card {

//   function __construct($controller) {
//     $this->cardID = "supercell_blue";
//     $this->controller = $controller;
//     }

//   function PlayAbility($from, $resourcesPaid, $target = '-', $additionalCosts = '-', $uniqueID = '-1', $layerIndex = -1) {
//     return "";
//   }
// }


// class territorial_domain_blue extends Card {

//   function __construct($controller) {
//     $this->cardID = "territorial_domain_blue";
//     $this->controller = $controller;
//     }

//   function PlayAbility($from, $resourcesPaid, $target = '-', $additionalCosts = '-', $uniqueID = '-1', $layerIndex = -1) {
//     return "";
//   }
// }


// class the_grain_that_tips_the_scale_blue extends Card {

//   function __construct($controller) {
//     $this->cardID = "the_grain_that_tips_the_scale_blue";
//     $this->controller = $controller;
//     }

//   function PlayAbility($from, $resourcesPaid, $target = '-', $additionalCosts = '-', $uniqueID = '-1', $layerIndex = -1) {
//     return "";
//   }
// }


// class the_weakest_link_red extends Card {

//   function __construct($controller) {
//     $this->cardID = "the_weakest_link_red";
//     $this->controller = $controller;
//     }

//   function PlayAbility($from, $resourcesPaid, $target = '-', $additionalCosts = '-', $uniqueID = '-1', $layerIndex = -1) {
//     return "";
//   }
// }


// class three_visits_red extends Card {

//   function __construct($controller) {
//     $this->cardID = "three_visits_red";
//     $this->controller = $controller;
//     }

//   function PlayAbility($from, $resourcesPaid, $target = '-', $additionalCosts = '-', $uniqueID = '-1', $layerIndex = -1) {
//     return "";
//   }
// }


// class tidal_surge_blue extends Card {

//   function __construct($controller) {
//     $this->cardID = "tidal_surge_blue";
//     $this->controller = $controller;
//     }

//   function PlayAbility($from, $resourcesPaid, $target = '-', $additionalCosts = '-', $uniqueID = '-1', $layerIndex = -1) {
//     return "";
//   }
// }


// class tide_chakra_red extends Card {

//   function __construct($controller) {
//     $this->cardID = "tide_chakra_red";
//     $this->controller = $controller;
//     }

//   function PlayAbility($from, $resourcesPaid, $target = '-', $additionalCosts = '-', $uniqueID = '-1', $layerIndex = -1) {
//     return "";
//   }
// }


// class tide_chakra_yellow extends Card {

//   function __construct($controller) {
//     $this->cardID = "tide_chakra_yellow";
//     $this->controller = $controller;
//     }

//   function PlayAbility($from, $resourcesPaid, $target = '-', $additionalCosts = '-', $uniqueID = '-1', $layerIndex = -1) {
//     return "";
//   }
// }


// class tide_chakra_blue extends Card {

//   function __construct($controller) {
//     $this->cardID = "tide_chakra_blue";
//     $this->controller = $controller;
//     }

//   function PlayAbility($from, $resourcesPaid, $target = '-', $additionalCosts = '-', $uniqueID = '-1', $layerIndex = -1) {
//     return "";
//   }
// }


// class tiger_form_incantation_red extends Card {

//   function __construct($controller) {
//     $this->cardID = "tiger_form_incantation_red";
//     $this->controller = $controller;
//     }

//   function PlayAbility($from, $resourcesPaid, $target = '-', $additionalCosts = '-', $uniqueID = '-1', $layerIndex = -1) {
//     return "";
//   }
// }


// class tiger_form_incantation_yellow extends Card {

//   function __construct($controller) {
//     $this->cardID = "tiger_form_incantation_yellow";
//     $this->controller = $controller;
//     }

//   function PlayAbility($from, $resourcesPaid, $target = '-', $additionalCosts = '-', $uniqueID = '-1', $layerIndex = -1) {
//     return "";
//   }
// }


// class tiger_form_incantation_blue extends Card {

//   function __construct($controller) {
//     $this->cardID = "tiger_form_incantation_blue";
//     $this->controller = $controller;
//     }

//   function PlayAbility($from, $resourcesPaid, $target = '-', $additionalCosts = '-', $uniqueID = '-1', $layerIndex = -1) {
//     return "";
//   }
// }


// class tiger_taming_khakkara extends Card {

//   function __construct($controller) {
//     $this->cardID = "tiger_taming_khakkara";
//     $this->controller = $controller;
//     }

//   function PlayAbility($from, $resourcesPaid, $target = '-', $additionalCosts = '-', $uniqueID = '-1', $layerIndex = -1) {
//     return "";
//   }
// }


// class tooth_and_claw_red extends Card {

//   function __construct($controller) {
//     $this->cardID = "tooth_and_claw_red";
//     $this->controller = $controller;
//     }

//   function PlayAbility($from, $resourcesPaid, $target = '-', $additionalCosts = '-', $uniqueID = '-1', $layerIndex = -1) {
//     return "";
//   }
// }


// class traverse_the_universe extends Card {

//   function __construct($controller) {
//     $this->cardID = "traverse_the_universe";
//     $this->controller = $controller;
//     }

//   function PlayAbility($from, $resourcesPaid, $target = '-', $additionalCosts = '-', $uniqueID = '-1', $layerIndex = -1) {
//     return "";
//   }
// }


// class truths_retold extends Card {

//   function __construct($controller) {
//     $this->cardID = "truths_retold";
//     $this->controller = $controller;
//     }

//   function PlayAbility($from, $resourcesPaid, $target = '-', $additionalCosts = '-', $uniqueID = '-1', $layerIndex = -1) {
//     return "";
//   }
// }


// class twelve_petal_kasaya extends Card {

//   function __construct($controller) {
//     $this->cardID = "twelve_petal_kasaya";
//     $this->controller = $controller;
//     }

//   function PlayAbility($from, $resourcesPaid, $target = '-', $additionalCosts = '-', $uniqueID = '-1', $layerIndex = -1) {
//     return "";
//   }
// }


// class undertow_stilettos extends Card {

//   function __construct($controller) {
//     $this->cardID = "undertow_stilettos";
//     $this->controller = $controller;
//     }

//   function PlayAbility($from, $resourcesPaid, $target = '-', $additionalCosts = '-', $uniqueID = '-1', $layerIndex = -1) {
//     return "";
//   }
// }


// class unravel_aggression_blue extends Card {

//   function __construct($controller) {
//     $this->cardID = "unravel_aggression_blue";
//     $this->controller = $controller;
//     }

//   function PlayAbility($from, $resourcesPaid, $target = '-', $additionalCosts = '-', $uniqueID = '-1', $layerIndex = -1) {
//     return "";
//   }
// }


// class untamed_red extends Card {

//   function __construct($controller) {
//     $this->cardID = "untamed_red";
//     $this->controller = $controller;
//     }

//   function PlayAbility($from, $resourcesPaid, $target = '-', $additionalCosts = '-', $uniqueID = '-1', $layerIndex = -1) {
//     return "";
//   }
// }


// class untamed_yellow extends Card {

//   function __construct($controller) {
//     $this->cardID = "untamed_yellow";
//     $this->controller = $controller;
//     }

//   function PlayAbility($from, $resourcesPaid, $target = '-', $additionalCosts = '-', $uniqueID = '-1', $layerIndex = -1) {
//     return "";
//   }
// }


// class untamed_blue extends Card {

//   function __construct($controller) {
//     $this->cardID = "untamed_blue";
//     $this->controller = $controller;
//     }

//   function PlayAbility($from, $resourcesPaid, $target = '-', $additionalCosts = '-', $uniqueID = '-1', $layerIndex = -1) {
//     return "";
//   }
// }


// class uphold_tradition extends Card {

//   function __construct($controller) {
//     $this->cardID = "uphold_tradition";
//     $this->controller = $controller;
//     }

//   function PlayAbility($from, $resourcesPaid, $target = '-', $additionalCosts = '-', $uniqueID = '-1', $layerIndex = -1) {
//     return "";
//   }
// }


// class vengeful_apparition_red extends Card {

//   function __construct($controller) {
//     $this->cardID = "vengeful_apparition_red";
//     $this->controller = $controller;
//     }

//   function PlayAbility($from, $resourcesPaid, $target = '-', $additionalCosts = '-', $uniqueID = '-1', $layerIndex = -1) {
//     return "";
//   }
// }


// class vengeful_apparition_yellow extends Card {

//   function __construct($controller) {
//     $this->cardID = "vengeful_apparition_yellow";
//     $this->controller = $controller;
//     }

//   function PlayAbility($from, $resourcesPaid, $target = '-', $additionalCosts = '-', $uniqueID = '-1', $layerIndex = -1) {
//     return "";
//   }
// }


// class vengeful_apparition_blue extends Card {

//   function __construct($controller) {
//     $this->cardID = "vengeful_apparition_blue";
//     $this->controller = $controller;
//     }

//   function PlayAbility($from, $resourcesPaid, $target = '-', $additionalCosts = '-', $uniqueID = '-1', $layerIndex = -1) {
//     return "";
//   }
// }


// class venomous_bite_red extends Card {

//   function __construct($controller) {
//     $this->cardID = "venomous_bite_red";
//     $this->controller = $controller;
//     }

//   function PlayAbility($from, $resourcesPaid, $target = '-', $additionalCosts = '-', $uniqueID = '-1', $layerIndex = -1) {
//     return "";
//   }
// }


// class venomous_bite_yellow extends Card {

//   function __construct($controller) {
//     $this->cardID = "venomous_bite_yellow";
//     $this->controller = $controller;
//     }

//   function PlayAbility($from, $resourcesPaid, $target = '-', $additionalCosts = '-', $uniqueID = '-1', $layerIndex = -1) {
//     return "";
//   }
// }


// class venomous_bite_blue extends Card {

//   function __construct($controller) {
//     $this->cardID = "venomous_bite_blue";
//     $this->controller = $controller;
//     }

//   function PlayAbility($from, $resourcesPaid, $target = '-', $additionalCosts = '-', $uniqueID = '-1', $layerIndex = -1) {
//     return "";
//   }
// }


// class visit_goldmane_estate_blue extends Card {

//   function __construct($controller) {
//     $this->cardID = "visit_goldmane_estate_blue";
//     $this->controller = $controller;
//     }

//   function PlayAbility($from, $resourcesPaid, $target = '-', $additionalCosts = '-', $uniqueID = '-1', $layerIndex = -1) {
//     return "";
//   }
// }


// class visit_the_golden_anvil_blue extends Card {

//   function __construct($controller) {
//     $this->cardID = "visit_the_golden_anvil_blue";
//     $this->controller = $controller;
//     }

//   function PlayAbility($from, $resourcesPaid, $target = '-', $additionalCosts = '-', $uniqueID = '-1', $layerIndex = -1) {
//     return "";
//   }
// }


// class waning_vengeance_red extends Card {

//   function __construct($controller) {
//     $this->cardID = "waning_vengeance_red";
//     $this->controller = $controller;
//     }

//   function PlayAbility($from, $resourcesPaid, $target = '-', $additionalCosts = '-', $uniqueID = '-1', $layerIndex = -1) {
//     return "";
//   }
// }


// class waning_vengeance_yellow extends Card {

//   function __construct($controller) {
//     $this->cardID = "waning_vengeance_yellow";
//     $this->controller = $controller;
//     }

//   function PlayAbility($from, $resourcesPaid, $target = '-', $additionalCosts = '-', $uniqueID = '-1', $layerIndex = -1) {
//     return "";
//   }
// }


// class waning_vengeance_blue extends Card {

//   function __construct($controller) {
//     $this->cardID = "waning_vengeance_blue";
//     $this->controller = $controller;
//     }

//   function PlayAbility($from, $resourcesPaid, $target = '-', $additionalCosts = '-', $uniqueID = '-1', $layerIndex = -1) {
//     return "";
//   }
// }


// class wash_away_blue extends Card {

//   function __construct($controller) {
//     $this->cardID = "wash_away_blue";
//     $this->controller = $controller;
//     }

//   function PlayAbility($from, $resourcesPaid, $target = '-', $additionalCosts = '-', $uniqueID = '-1', $layerIndex = -1) {
//     return "";
//   }
// }


// class water_the_seeds_red extends Card {

//   function __construct($controller) {
//     $this->cardID = "water_the_seeds_red";
//     $this->controller = $controller;
//     }

//   function PlayAbility($from, $resourcesPaid, $target = '-', $additionalCosts = '-', $uniqueID = '-1', $layerIndex = -1) {
//     return "";
//   }
// }


// class water_the_seeds_yellow extends Card {

//   function __construct($controller) {
//     $this->cardID = "water_the_seeds_yellow";
//     $this->controller = $controller;
//     }

//   function PlayAbility($from, $resourcesPaid, $target = '-', $additionalCosts = '-', $uniqueID = '-1', $layerIndex = -1) {
//     return "";
//   }
// }


// class water_the_seeds_blue extends Card {

//   function __construct($controller) {
//     $this->cardID = "water_the_seeds_blue";
//     $this->controller = $controller;
//     }

//   function PlayAbility($from, $resourcesPaid, $target = '-', $additionalCosts = '-', $uniqueID = '-1', $layerIndex = -1) {
//     return "";
//   }
// }


// class waves_of_aqua_marine extends Card {

//   function __construct($controller) {
//     $this->cardID = "waves_of_aqua_marine";
//     $this->controller = $controller;
//     }

//   function PlayAbility($from, $resourcesPaid, $target = '-', $additionalCosts = '-', $uniqueID = '-1', $layerIndex = -1) {
//     return "";
//   }
// }


// class waxing_specter_red extends Card {

//   function __construct($controller) {
//     $this->cardID = "waxing_specter_red";
//     $this->controller = $controller;
//     }

//   function PlayAbility($from, $resourcesPaid, $target = '-', $additionalCosts = '-', $uniqueID = '-1', $layerIndex = -1) {
//     return "";
//   }
// }


// class waxing_specter_yellow extends Card {

//   function __construct($controller) {
//     $this->cardID = "waxing_specter_yellow";
//     $this->controller = $controller;
//     }

//   function PlayAbility($from, $resourcesPaid, $target = '-', $additionalCosts = '-', $uniqueID = '-1', $layerIndex = -1) {
//     return "";
//   }
// }


// class waxing_specter_blue extends Card {

//   function __construct($controller) {
//     $this->cardID = "waxing_specter_blue";
//     $this->controller = $controller;
//     }

//   function PlayAbility($from, $resourcesPaid, $target = '-', $additionalCosts = '-', $uniqueID = '-1', $layerIndex = -1) {
//     return "";
//   }
// }


// class wide_blue_yonder_blue extends Card {

//   function __construct($controller) {
//     $this->cardID = "wide_blue_yonder_blue";
//     $this->controller = $controller;
//     }

//   function PlayAbility($from, $resourcesPaid, $target = '-', $additionalCosts = '-', $uniqueID = '-1', $layerIndex = -1) {
//     return "";
//   }
// }


// class wind_chakra_red extends Card {

//   function __construct($controller) {
//     $this->cardID = "wind_chakra_red";
//     $this->controller = $controller;
//     }

//   function PlayAbility($from, $resourcesPaid, $target = '-', $additionalCosts = '-', $uniqueID = '-1', $layerIndex = -1) {
//     return "";
//   }
// }


// class wind_chakra_yellow extends Card {

//   function __construct($controller) {
//     $this->cardID = "wind_chakra_yellow";
//     $this->controller = $controller;
//     }

//   function PlayAbility($from, $resourcesPaid, $target = '-', $additionalCosts = '-', $uniqueID = '-1', $layerIndex = -1) {
//     return "";
//   }
// }


// class wind_chakra_blue extends Card {

//   function __construct($controller) {
//     $this->cardID = "wind_chakra_blue";
//     $this->controller = $controller;
//     }

//   function PlayAbility($from, $resourcesPaid, $target = '-', $additionalCosts = '-', $uniqueID = '-1', $layerIndex = -1) {
//     return "";
//   }
// }


// class zen extends Card {

//   function __construct($controller) {
//     $this->cardID = "zen";
//     $this->controller = $controller;
//     }

//   function PlayAbility($from, $resourcesPaid, $target = '-', $additionalCosts = '-', $uniqueID = '-1', $layerIndex = -1) {
//     return "";
//   }
// }


// class zen_tamer_of_purpose extends Card {

//   function __construct($controller) {
//     $this->cardID = "zen_tamer_of_purpose";
//     $this->controller = $controller;
//     }

//   function PlayAbility($from, $resourcesPaid, $target = '-', $additionalCosts = '-', $uniqueID = '-1', $layerIndex = -1) {
//     return "";
//   }
// }


// class MST000_inner_chi_blue extends Card {

//   function __construct($controller) {
//     $this->cardID = "MST000_inner_chi_blue";
//     $this->controller = $controller;
//     }

//   function PlayAbility($from, $resourcesPaid, $target = '-', $additionalCosts = '-', $uniqueID = '-1', $layerIndex = -1) {
//     return "";
//   }
// }


// class MST010_inner_chi_blue extends Card {

//   function __construct($controller) {
//     $this->cardID = "MST010_inner_chi_blue";
//     $this->controller = $controller;
//     }

//   function PlayAbility($from, $resourcesPaid, $target = '-', $additionalCosts = '-', $uniqueID = '-1', $layerIndex = -1) {
//     return "";
//   }
// }


// class MST032_inner_chi_blue extends Card {

//   function __construct($controller) {
//     $this->cardID = "MST032_inner_chi_blue";
//     $this->controller = $controller;
//     }

//   function PlayAbility($from, $resourcesPaid, $target = '-', $additionalCosts = '-', $uniqueID = '-1', $layerIndex = -1) {
//     return "";
//   }
// }


// class MST053_inner_chi_blue extends Card {

//   function __construct($controller) {
//     $this->cardID = "MST053_inner_chi_blue";
//     $this->controller = $controller;
//     }

//   function PlayAbility($from, $resourcesPaid, $target = '-', $additionalCosts = '-', $uniqueID = '-1', $layerIndex = -1) {
//     return "";
//   }
// }


// class MST095_inner_chi_blue extends Card {

//   function __construct($controller) {
//     $this->cardID = "MST095_inner_chi_blue";
//     $this->controller = $controller;
//     }

//   function PlayAbility($from, $resourcesPaid, $target = '-', $additionalCosts = '-', $uniqueID = '-1', $layerIndex = -1) {
//     return "";
//   }
// }


// class MST096_inner_chi_blue extends Card {

//   function __construct($controller) {
//     $this->cardID = "MST096_inner_chi_blue";
//     $this->controller = $controller;
//     }

//   function PlayAbility($from, $resourcesPaid, $target = '-', $additionalCosts = '-', $uniqueID = '-1', $layerIndex = -1) {
//     return "";
//   }
// }


// class MST097_inner_chi_blue extends Card {

//   function __construct($controller) {
//     $this->cardID = "MST097_inner_chi_blue";
//     $this->controller = $controller;
//     }

//   function PlayAbility($from, $resourcesPaid, $target = '-', $additionalCosts = '-', $uniqueID = '-1', $layerIndex = -1) {
//     return "";
//   }
// }


// class MST098_inner_chi_blue extends Card {

//   function __construct($controller) {
//     $this->cardID = "MST098_inner_chi_blue";
//     $this->controller = $controller;
//     }

//   function PlayAbility($from, $resourcesPaid, $target = '-', $additionalCosts = '-', $uniqueID = '-1', $layerIndex = -1) {
//     return "";
//   }
// }


// class MST099_inner_chi_blue extends Card {

//   function __construct($controller) {
//     $this->cardID = "MST099_inner_chi_blue";
//     $this->controller = $controller;
//     }

//   function PlayAbility($from, $resourcesPaid, $target = '-', $additionalCosts = '-', $uniqueID = '-1', $layerIndex = -1) {
//     return "";
//   }
// }


// class MST100_inner_chi_blue extends Card {

//   function __construct($controller) {
//     $this->cardID = "MST100_inner_chi_blue";
//     $this->controller = $controller;
//     }

//   function PlayAbility($from, $resourcesPaid, $target = '-', $additionalCosts = '-', $uniqueID = '-1', $layerIndex = -1) {
//     return "";
//   }
// }


// class MST101_inner_chi_blue extends Card {

//   function __construct($controller) {
//     $this->cardID = "MST101_inner_chi_blue";
//     $this->controller = $controller;
//     }

//   function PlayAbility($from, $resourcesPaid, $target = '-', $additionalCosts = '-', $uniqueID = '-1', $layerIndex = -1) {
//     return "";
//   }
// }


// class MST102_inner_chi_blue extends Card {

//   function __construct($controller) {
//     $this->cardID = "MST102_inner_chi_blue";
//     $this->controller = $controller;
//     }

//   function PlayAbility($from, $resourcesPaid, $target = '-', $additionalCosts = '-', $uniqueID = '-1', $layerIndex = -1) {
//     return "";
//   }
// }


?>
