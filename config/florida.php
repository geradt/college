<?php

return [

    /*
    | Institution sectors. Colour drives map dots, badges and legend chips.
    */
    'sectors' => [
        'University' => ['label' => 'Public university', 'short' => 'Public university', 'control' => 'Public', 'color' => '#0f7d80', 'tint' => '#eaf5f5', 'textColor' => '#0a5457'],
        'State College' => ['label' => 'State college', 'short' => 'State college', 'control' => 'Public', 'color' => '#8a5a17', 'tint' => '#fbf2e4', 'textColor' => '#6d4611'],
        'Private University' => ['label' => 'Private university', 'short' => 'Private', 'control' => 'Private', 'color' => '#4b4aa8', 'tint' => '#eeeefa', 'textColor' => '#3a3a86'],
    ],

    /*
    | Strength profile, deliberately not a ranking: 1–4 per metric, covering
    | the twelve public universities where the state publishes comparable data.
    | Placeholder values for design review.
    */
    'strengths' => [
        'metrics' => [
            ['id' => 'research', 'label' => 'Research & labs', 'note' => 'Funded research, lab access, chances to work on a real study as an undergrad.'],
            ['id' => 'afford', 'label' => 'Affordability', 'note' => 'Net cost after typical Florida aid, including Bright Futures.'],
            ['id' => 'classes', 'label' => 'Small classes', 'note' => 'How often you are in a room small enough that the professor knows your name.'],
            ['id' => 'ontime', 'label' => 'Finishing on time', 'note' => 'Share of students who finish in four years without extra semesters.'],
            ['id' => 'pay', 'label' => 'Pay after graduating', 'note' => 'Median earnings of graduates a few years out, across all majors.'],
        ],
        'scores' => [
            'uf' => [4, 3, 2, 4, 4], 'fsu' => [4, 3, 2, 4, 3], 'ucf' => [3, 4, 1, 3, 3], 'usf' => [4, 3, 2, 3, 3],
            'fiu' => [3, 3, 1, 2, 3], 'fau' => [2, 3, 3, 2, 2], 'unf' => [2, 3, 3, 3, 3], 'uwf' => [2, 4, 3, 3, 2],
            'famu' => [2, 4, 3, 2, 3], 'fgcu' => [2, 4, 3, 2, 2], 'flpoly' => [3, 4, 4, 2, 4], 'ncf' => [2, 3, 4, 2, 2],
        ],
    ],

];
