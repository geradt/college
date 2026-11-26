<?php

return [
    // "Today" for reminder emails. The panhandle is an hour behind, which a
    // morning send doesn't notice.
    'timezone' => 'America/New_York',

    /*
    | Colours for each sector id in the sectors table. They drive map dots,
    | badges and legend chips. Labels and public/private come from the table.
    */
    'sector_colours' => [
        'state_university' => ['color' => '#0f7d80', 'tint' => '#eaf5f5', 'textColor' => '#0a5457'],
        'state_college' => ['color' => '#8a5a17', 'tint' => '#fbf2e4', 'textColor' => '#6d4611'],
        'private_college_university' => ['color' => '#4b4aa8', 'tint' => '#eeeefa', 'textColor' => '#3a3a86'],
        'default' => ['color' => '#0f7d80', 'tint' => '#ecefef', 'textColor' => '#0a5457'],
    ],

];
