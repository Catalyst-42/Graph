<?php
$data = __DIR__ . '/data.json';

if (!file_exists($data)) {
  http_response_code(500);
  echo "Data file was not found";
  exit;
}

$json = file_get_contents($data);
$data = json_decode($json, true);
$nodes = $data['nodes'] ?? [];
$edges = $data['edges'] ?? [];

$nodes_by_id = [];
foreach ($nodes as $n) {
  $nodes_by_id[$n['id']] = $n;
}

$categories = [];
foreach ($nodes as $n) {
  if (isset($n['level']) && $n['level'] == 1) {
    $categories[] = $n;
  }
}

ob_start();
?>

<!DOCTYPE html>
<html>

<head>
  <meta charset="UTF-8">
  <title>Links</title>
  <style>
    span, .muted {
      color: gray;
    }
  </style>
</head>

<body>
  <ul>
    <?php foreach ($categories as $c): ?>
      <li>
        <?php echo htmlspecialchars($c['label']); ?>
        <ul>
          <?php foreach ($edges as $e): ?>
            <?php if ($e['from'] == $c['id']):
              $to = $e['to'];

              if (!isset($nodes_by_id[$to]))
                continue;

              $child = $nodes_by_id[$to];
              $url = $child['url'] ?? null;
              $active = $child['active'] ?? false;
              $display = $child['label'] ?? $to;
            ?>
              <li>
                <?php if ($url && $active): ?>
                  <a href="<?php echo htmlspecialchars($url); ?>">
                    <?php echo htmlspecialchars($display); ?>
                  </a>
                <?php else: ?>
                  <span>
                    <?php echo htmlspecialchars($display); ?>
                  </span>
                <?php endif; ?>
              </li>
            <?php endif; ?>
          <?php endforeach; ?>
        </ul>
      </li>
    <?php endforeach; ?>
  </ul>
</body>

</html>

<?php
$html = ob_get_clean();

$config = [
  'indent'         => true,
  'indent-spaces'  => 2,
];

$tidy = new tidy();
$tidy->parseString($html, $config, 'utf8');
$tidy->cleanRepair();

echo $tidy;
?>
