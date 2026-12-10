<?php

return [
    'options' => 'ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE utf8mb4_bin',
    'create' => <<<SQL
        id INT(6) UNSIGNED AUTO_INCREMENT PRIMARY KEY,
        remark varchar(500) CHARACTER SET utf8mb4 COLLATE utf8mb4_bin NOT NULL,
        display_order INT NOT NULL DEFAULT 0,
        button_style VARCHAR(16) NOT NULL DEFAULT '',
        button_custom_emoji_id VARCHAR(64) NOT NULL DEFAULT '',
        button_emoji_fallback VARCHAR(32) NOT NULL DEFAULT ''
        SQL,
    'columns' => [
        ['display_order', null, 'INT NOT NULL DEFAULT 0'],
        ['button_style', '', "VARCHAR(16) NOT NULL DEFAULT ''"],
        ['button_custom_emoji_id', '', "VARCHAR(64) NOT NULL DEFAULT ''"],
        ['button_emoji_fallback', '', "VARCHAR(32) NOT NULL DEFAULT ''"],
    ],
];
