<?php

$configFile = __DIR__ . '/config.yaml';

if (is_file($configFile)) {
    $config = yaml_parse_file($configFile);
} else {
    $config = [];
}

$theme = $config['root']['theme'] ?? 'base';
$title = $config['root']['title'] ?? 'Projects';

function renderList(array $items) {
    $html = '<ul>';

    foreach ($items as $item) {
        $title = htmlspecialchars($item['title'] ?? '');
        $url = htmlspecialchars($item['url'] ?? '');

        $html .= '<li>';

        if ($url) {
            $html .= '<a href="' . $url . '">' . $title . '</a>';
        } else {
            $html .= '<span class="muted">' . $title . '</span>';
        }

        if (!empty($item['children'])) {
            $html .= renderList($item['children']);
        }

        $html .= '</li>';
    }

    return $html . '</ul>';
}

function renderAlive(array $urls, array $items) {
    $html = '<ul><li><span class="muted">alive</span><ul>';

    foreach ($urls as $url) {
        $item = findByUrl($items, $url);

        if ($item) {
            $html .= '<li><a href="' .
                htmlspecialchars($url) . '">' .
                htmlspecialchars($item['title']) .
                '</a></li>';
        }
    }

    return $html . '</ul></li></ul>';
}

function findByUrl(array $items, string $url) {
    foreach ($items as $item) {
        if (($item['url'] ?? null) === $url) {
            return $item;
        }

        if (!empty($item['children'])) {
            $found = findByUrl($item['children'], $url);

            if ($found) {
                return $found;
            }
        }
    }

    return null;
}

?>

<!DOCTYPE html>
<html>

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">

    <title><?= htmlspecialchars($title) ?></title>

    <link rel="stylesheet" href="styles/base.css">
    <link rel="stylesheet" href="styles/<?= htmlspecialchars($theme) ?>.css">
</head>

<body class="<?= htmlspecialchars($theme) ?>">
    <div class="layout">
        <div class="projects">
            <ul>
                <li>
                    <span class="muted">projects</span>
                    <?= renderList($config['projects'] ?? []) ?>
                </li>
            </ul>
        </div>
        <div class="right">
            <div>
                <?= renderAlive(
                    $config['alive'] ?? [],
                    $config['projects'] ?? []
                ) ?>
            </div>
            <div>
                <ul>
                    <li>
                        <span class="muted">other</span>
                        <?= renderList($config['other'] ?? []) ?>
                    </li>
                </ul>
            </div>
        </div>
    </div>
</body>

</html>
