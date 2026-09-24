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

function renderNodeListItem($nodeId, $nodesById, $edges, &$visited = [])
{
  if (!isset($nodesById[$nodeId]) || isset($visited[$nodeId])) {
    return '';
  }

  $visited[$nodeId] = true;
  $node = $nodesById[$nodeId];
  $label = $node['label'] ?? $node['id'];
  $display = $label ?: $nodeId;
  $url = $node['url'] ?? null;
  $active = $node['active'] ?? false;

  $children = [];
  foreach ($edges as $edge) {
    if (($edge['from'] ?? null) == $nodeId) {
      $childId = $edge['to'] ?? null;
      if ($childId && isset($nodesById[$childId])) {
        $children[] = $nodesById[$childId];
      }
    }
  }

  $html = '<li>';
  if ($url && $active) {
    $html .= '<a href="' . htmlspecialchars($url) . '">';
    $html .= htmlspecialchars($display);
    $html .= '</a>';
  } else {
    $html .= '<span>' . htmlspecialchars($display) . '</span>';
  }

  if (!empty($children)) {
    $html .= '<ul>';
    foreach ($children as $child) {
      $html .= renderNodeListItem($child['id'], $nodesById, $edges, $visited);
    }
    $html .= '</ul>';
  }

  $html .= '</li>';
  return $html;
}

$topLevelNodes = [];
foreach ($nodes as $n) {
  if (isset($n['level']) && $n['level'] == 1) {
    $topLevelNodes[] = $n;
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
    span,
    .muted {
      color: gray;
    }
  </style>
</head>

<body>
  <ul>
    <?php foreach ($topLevelNodes as $node): ?>
      <?php echo renderNodeListItem($node['id'], $nodes_by_id, $edges); ?>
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