<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Default Driver
    |--------------------------------------------------------------------------
    |
    | The default detection driver. 'regex' provides full obfuscation
    | detection. 'pattern' is faster but only matches exact words.
    |
    */
    'default' => env('BLASP_DRIVER', 'regex'),

    /*
    |--------------------------------------------------------------------------
    | Default Language
    |--------------------------------------------------------------------------
    |
    | The default language to use for profanity detection.
    |
    */
    'language' => env('BLASP_LANGUAGE', 'english'),

    // Backward compat alias
    'default_language' => env('BLASP_LANGUAGE', 'english'),

    /*
    |--------------------------------------------------------------------------
    | Mask Character
    |--------------------------------------------------------------------------
    |
    | The character used to mask detected profanities.
    |
    */
    'mask' => '*',

    // Backward compat alias
    'mask_character' => '*',

    /*
    |--------------------------------------------------------------------------
    | Minimum Severity
    |--------------------------------------------------------------------------
    |
    | The minimum severity level to detect. Words below this severity
    | will be ignored. Options: mild, moderate, high, extreme
    |
    */
    'severity' => 'mild',

    /*
    |--------------------------------------------------------------------------
    | Events
    |--------------------------------------------------------------------------
    |
    | When enabled, ProfanityDetected events will be fired automatically
    | when profanity is found during a check.
    |
    */
    'events' => false,

    /*
    |--------------------------------------------------------------------------
    | Cache Configuration
    |--------------------------------------------------------------------------
    */
    'cache' => [
        'enabled' => true,
        'driver' => env('BLASP_CACHE_DRIVER'),
        'ttl' => 86400,
        // false: la caché guardaría 24 horas el texto original de cada comentario censurado
        'results' => false,
    ],

    // Backward compat alias
    'cache_driver' => env('BLASP_CACHE_DRIVER'),

    /*
    |--------------------------------------------------------------------------
    | Middleware Configuration
    |--------------------------------------------------------------------------
    */
    'middleware' => [
        'action' => 'reject',
        'fields' => ['*'],
        'except' => ['password', 'email', '_token'],
        'severity' => 'mild',
    ],

    /*
    |--------------------------------------------------------------------------
    | Model Configuration
    |--------------------------------------------------------------------------
    |
    | Controls how the Blaspable trait behaves on Eloquent models.
    | 'sanitize' replaces profanity with the mask character.
    | 'reject' throws a ProfanityRejectedException instead of saving.
    |
    */
    'model' => [
        'mode' => env('BLASP_MODEL_MODE', 'sanitize'),
    ],

    /*
    |--------------------------------------------------------------------------
    | Driver-Specific Configuration
    |--------------------------------------------------------------------------
    */
    'drivers' => [
        'pipeline' => [
            'drivers' => ['regex', 'phonetic'],
        ],

        'phonetic' => [
            'phonemes' => 4,              // metaphone code length (2-8, lower=more aggressive)
            'min_word_length' => 3,        // skip words shorter than this
            'max_distance_ratio' => 0.6,   // levenshtein threshold (0.3-0.8, lower=stricter)
            'supported_languages' => ['english'],
            'false_positives' => [
                'fork', 'forked', 'forking',
                'beach', 'beaches',
                'witch', 'witches',
                'sheet', 'sheets',
                'deck', 'decks',
                'count', 'counts', 'counter', 'county',
                'ship', 'shipped', 'shipping',
                'duck', 'ducked', 'ducking',
                'fudge', 'fudging',
                'buck', 'bucks',
                'puck', 'pucks',
                'bass',
                'mass',
                'pass', 'passed',
                'heck',
                'shoot', 'shot',
                'what', 'white', 'while', 'whole',
            ],
        ],
    ],

    /*
    |--------------------------------------------------------------------------
    | Character Separators
    |--------------------------------------------------------------------------
    */
    'separators' => [
        '@', '#', '%', '&', '_', ';', "'", '"', ',', '~', '`', '|',
        '!', '$', '^', '*', '(', ')', '-', '+', '=', '{', '}',
        '[', ']', ':', '<', '>', '?', '.', '/',
    ],

    /*
    |--------------------------------------------------------------------------
    | Character Substitutions
    |--------------------------------------------------------------------------
    */
    'substitutions' => [
        '/a/' => ['a', '4', '@', '*', 'Á', 'á', 'À', 'Â', 'à', 'Â', 'â', 'Ä', 'ä', 'Ã', 'ã', 'Å', 'å', 'æ', 'Æ', 'α', 'Δ', 'Λ', 'λ'],
        '/b/' => ['b', '8', '\\', '3', '*', 'ß', 'Β', 'β'],
        '/c/' => ['c', '*', 'Ç', 'ç', 'ć', 'Ć', 'č', 'Č', '¢', '€', '<', '(', '{', '©'],
        '/d/' => ['d', '*', '\\', ')', 'Þ', 'þ', 'Ð', 'ð'],
        '/e/' => ['e', '3', '*', '€', 'È', 'è', 'É', 'é', 'Ê', 'ê', 'ë', 'Ë', 'ē', 'Ē', 'ė', 'Ė', 'ę', 'Ę', '∑'],
        '/f/' => ['f', '*', 'ƒ'],
        '/g/' => ['g', '6', '9', '*'],
        '/h/' => ['h', '*', 'Η'],
        '/i/' => ['i', '!', '|', ']', '[', '1', '*', '∫', 'Ì', 'Í', 'Î', 'Ï', 'ì', 'í', 'î', 'ï', 'ī', 'Ī', 'į', 'Į'],
        '/j/' => ['j', '*'],
        '/k/' => ['k', '*', 'Κ', 'κ'],
        '/l/' => ['l', '!', '|', ']', '[', '*', '£', '∫', 'Ì', 'Í', 'Î', 'Ï', 'ł', 'Ł'],
        '/m/' => ['m', '*'],
        '/n/' => ['n', '*', 'η', 'Ν', 'Π', 'ñ', 'Ñ', 'ń', 'Ń'],
        '/o/' => ['o', '0', '*', 'Ο', 'ο', 'Φ', '¤', '°', 'ø', 'ô', 'Ô', 'ö', 'Ö', 'ò', 'Ò', 'ó', 'Ó', 'œ', 'Œ', 'ø', 'Ø', 'ō', 'Ō', 'õ', 'Õ'],
        '/p/' => ['p', '*', 'ρ', 'Ρ', '¶', 'þ'],
        '/q/' => ['q', '*'],
        '/r/' => ['r', '*', '®'],
        '/s/' => ['s', '5', '*', '\$', '§', 'ß', 'Ś', 'ś', 'Š', 'š'],
        '/t/' => ['t', '*', 'Τ', 'τ'],
        '/u/' => ['u', 'υ', 'µ', 'û', 'ü', 'ù', 'ú', 'ū', 'Û', 'Ü', 'Ù', 'Ú', 'Ū', '@', '*'],
        '/v/' => ['v', '*', 'υ', 'ν'],
        '/w/' => ['w', '*', 'ω', 'ψ', 'Ψ'],
        '/x/' => ['x', '*', 'Χ', 'χ'],
        '/y/' => ['y', '*', '¥', 'γ', 'ÿ', 'ý', 'Ÿ', 'Ý'],
        '/z/' => ['z', '*', 'Ζ', 'ž', 'Ž', 'ź', 'Ź', 'ż', 'Ż'],
    ],

    /*
    |--------------------------------------------------------------------------
    | False Positives
    |--------------------------------------------------------------------------
    */
    'false_positives' => [
        'hello', 'scunthorpe', 'cockburn', 'penistone', 'lightwater',
        'assume', 'bass', 'class', 'compass', 'pass',
        'dickinson', 'middlesex', 'cockerel', 'butterscotch', 'blackcock',
        'countryside', 'arsenal', 'flick', 'flicker', 'analyst',
        'cocktail', 'musicals hit', 'is hit', 'blackcocktail', 'its not',
    ],

    /*
    |--------------------------------------------------------------------------
    | Global Allow List
    |--------------------------------------------------------------------------
    |
    | Words in this list will never be flagged as profanity.
    |
    */
    'allow' => [],

    /*
    |--------------------------------------------------------------------------
    | Global Block List
    |--------------------------------------------------------------------------
    |
    | Additional words to always flag as profanity.
    |
    */
    'block' => [],

    /*
    |--------------------------------------------------------------------------
    | Backward Compatibility: Profanities
    |--------------------------------------------------------------------------
    |
    | Basic profanity list for backward compatibility.
    | Full lists are in config/languages/*.php
    |
    */
    'profanities' => [
        'fuck', 'shit', 'damn', 'bitch', 'ass', 'hell',
    ],

    /*
    |--------------------------------------------------------------------------
    | Comentarios (App\Models\Concerns\CensorsProfanity)
    |--------------------------------------------------------------------------
    |
    | languages: se comprueban los dos a la vez.
    | allow: palabras que la librería trae como malas y no lo son por sí mismas (la lista española
    | incluye «adiós», «triste» o «perro») o que salen en nombres y títulos (Moby Dick, Hell Girl).
    | Añadir aquí las que aparezcan mal censuradas.
    |
    */
    'comments' => [
        'languages' => ['spanish', 'english'],
        'allow' => [
            'negro', 'negra', 'negros', 'negras', 'negroes', 'homosexual', 'gays', 'lesbian', 'queer', 'queers',
            'gordo', 'gorda', 'huevos', 'concha', 'almeja', 'perro', 'perra', 'zorro', 'rabo', 'nabo', 'chorizo',
            'salchicha', 'salchichón', 'salchichon', 'miembro', 'caput', 'gusano', 'rata', 'orina', 'orín', 'orin',
            'orinarse', 'caca', 'trasero', 'nalgas', 'pechos', 'pene', 'zángano', 'zangano', 'desgraciado',
            'desgraciada', 'sinvergüenza', 'sinverguenza', 'sucio', 'sucia', 'asqueroso', 'asquerosa', 'repugnante',
            'vomitivo', 'vomitiva', 'nauseabundo', 'nauseabunda', 'escoria', 'basura', 'porquería', 'porqueria',
            'maldito', 'maldita', 'maldición', 'maldicion', 'condenado', 'condenada', 'molesto', 'molesta',
            'fastidioso', 'fastidiosa', 'anormal', 'deficiente', 'babas', 'ñoño', 'ñona', 'cursi', 'ridículo',
            'ridiculo', 'ridícula', 'ridicula', 'ballena', 'vaca', 'cerda', 'cerdo', 'chancho', 'chancha', 'marrano',
            'marrana', 'cochino', 'cochina', 'puerco', 'puerca', 'animal', 'bestia', 'salvaje', 'bárbaro', 'barbaro',
            'bárbara', 'barbara', 'bruto', 'bruta', 'burro', 'burra', 'asno', 'asna', 'mula', 'mulo', 'fiera',
            'demonio', 'diablo', 'diabla', 'satanás', 'satanas', 'lucifer', 'jolines', 'joline', 'jobar', 'joroba',
            'plasta', 'pesado', 'pesada', 'latoso', 'latosa', 'follón', 'follon', 'lío', 'lio', 'marrón', 'marron',
            'flatulencia', 'ventosidad', 'gases', 'heder', 'apestar', 'oler mal', 'tufo', 'peste', 'pestilencia',
            'putrefacción', 'putrefaccion', 'putrefacto', 'putrefacta', 'podrido', 'podrida', 'rancio', 'rancia',
            'agrio', 'agria', 'amargo', 'amarga', 'salado', 'salada', 'soso', 'sosa', 'insípido', 'insipido',
            'insípida', 'insipida', 'desabrido', 'desabrida', 'malo', 'mala', 'malísimo', 'malisimo', 'malísima',
            'malisima', 'pésimo', 'pesimo', 'pésima', 'pesima', 'horrible', 'horroroso', 'horrorosa', 'terrorífico',
            'terrorifico', 'terrorífica', 'terrorifica', 'espantoso', 'espantosa', 'horripilante', 'espeluznante',
            'escalofriante', 'siniestro', 'siniestra', 'tenebroso', 'tenebrosa', 'lúgubre', 'lugubre', 'sombrío',
            'sombrio', 'sombría', 'sombria', 'triste', 'melancólico', 'melancolico', 'melancólica', 'melancolica',
            'deprimido', 'deprimida', 'depresivo', 'depresiva', 'suicida', 'morir', 'muerte', 'muerto', 'muerta',
            'cadáver', 'cadaver', 'difunto', 'difunta', 'finado', 'finada', 'fallecido', 'fallecida', 'occiso',
            'occisa', 'fiambre', 'estirar la pata', 'diñar', 'dinar', 'palmar', 'pelar', 'espichar', 'fenecer',
            'expirar', 'perecer', 'sucumbir', 'fallecer', 'óbito', 'obito', 'defunción', 'defuncion', 'deceso',
            'tránsito', 'transito', 'partida', 'despedida', 'adiós', 'adios', 'hasta la vista', 'hasta luego',
            'hasta pronto', 'hasta mañana', 'hasta manana', 'chau', 'chao', 'bye', 'goodbye', 'tonto', 'tonta',
            'bobo', 'boba', 'pijo', 'mear', 'dick', 'dicks', 'hell', 'damn', 'darn', 'heck', 'crikey', 'bloody',
            'sucks', 'sucker', 'vomit', 'puke', 'trots', 'tramp', 'tart', 'git', 'twit', 'knob', 'pansy', 'hobo',
            'cracker', 'snatch', 'spook', 'scum', 'snot', 'slapper', 'smut', 'guido', 'pollock', 'cumquat',
            'playboy', 'nazi', 'hitler', 'jihad', 'commie', 'necro', 'torture', 'violate', 'molest', 'rapist',
            'raped', 'incest', 'sadist', 'brothel', 'bondage', 'feces', 'urine', 'urinate', 'sperm', 'semen',
            'uterus', 'vagina', 'vaginal', 'penile', 'rectum', 'orifice', 'areola', 'nipple', 'orgasm', 'libido',
            'tampon', 'lactate', 'hymen', 'herpes', 'enema', 'coitus', 'penas', 'punta', 'teste', 'shag', 'muff',
            'flasher', 'flamer', 'stabber', 'welcher', 'fondle',
        ],
    ],

];
