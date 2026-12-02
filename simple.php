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

function renderNodeContent($node)
{
  $label = $node['label'] ?? $node['id'];
  $display = $label ?: $node['id'];
  $url = $node['url'] ?? null;
  $active = $node['active'] ?? false;

  if ($url && $active) {
    return '<a href="' . htmlspecialchars($url) . '">' . htmlspecialchars($display) . '</a>';
  }
  return '<span class="muted">' . htmlspecialchars($display) . '</span>';
}

function renderLeaf($nodeId, $nodesById)
{
  if (!isset($nodesById[$nodeId])) {
    return '';
  }
  return '<li>' . renderNodeContent($nodesById[$nodeId]) . '</li>';
}

function renderNode($nodeId, $nodesById, $edges, &$visited)
{
  if (!isset($nodesById[$nodeId]) || isset($visited[$nodeId])) {
    return '';
  }

  $visited[$nodeId] = true;
  $node = $nodesById[$nodeId];

  $children = [];
  foreach ($edges as $edge) {
    if (($edge['from'] ?? null) == $nodeId) {
      $childId = $edge['to'] ?? null;
      if ($childId && isset($nodesById[$childId])) {
        $children[] = $nodesById[$childId];
      }
    }
  }

  $html = '<li>' . renderNodeContent($node);

  if (!empty($children)) {
    $html .= '<ul>';
    foreach ($children as $child) {
      $html .= renderNode($child['id'], $nodesById, $edges, $visited);
    }
    $html .= '</ul>';
  }

  $html .= '</li>';
  return $html;
}

$other_children = [];
foreach ($edges as $e) {
  if (($e['from'] ?? null) === 'other') {
    $other_children[] = $e['to'];
  }
}

$alive_nodes = [];
$year_nodes = [];
foreach ($nodes as $n) {
  if (!empty($n['alive'])) {
    $alive_nodes[] = $n['id'];
  }
  if (strpos($n['id'], 'year-') === 0 && ($n['level'] ?? 0) == 1) {
    $year_nodes[] = $n['id'];
  }
}

ob_start();
?>

<!DOCTYPE html>
<html>

<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <title>Links</title>
  <style>
    html, body {
      height: 100%;
      margin: 0px;
    }
    .layout {
      display: grid;
      grid-template-columns: 1fr 1fr;
      gap: 2rem;
      min-height: 100%;
    }
    .right {
      display: grid;
      grid-template-rows: 1fr 1fr;
    }
    .muted {
      color: gray;
    }
    @media (max-width: 700px) {
      .layout {
        grid-template-columns: 1fr;
        gap: 0;
      }
      .right {
        display: block;
        order: 1;
      }
      .years {
        order: 2;
        margin-top: 1em;
      }
      .years > ul,
      .right > div > ul {
        margin: 0;
      }
      .right > div + div {
        margin-top: 1em;
      }
    }
  </style>
</head>

<body>
  <div class="layout">
    <div class="years">
      <ul>
        <?php foreach ($year_nodes as $id): ?>
          <?php $v = []; ?>
          <?php echo renderNode($id, $nodes_by_id, $edges, $v); ?>
        <?php endforeach; ?>
      </ul>
    </div>
    <div class="right">
      <div>
        <ul>
          <li>
            <span class="muted">alive</span>
            <ul>
              <?php foreach ($alive_nodes as $id): ?>
                <?php echo renderLeaf($id, $nodes_by_id); ?>
              <?php endforeach; ?>
            </ul>
          </li>
        </ul>
      </div>
      <div>
        <ul>
          <li>
            <span class="muted">other</span>
            <ul>
              <?php foreach ($other_children as $id): ?>
                <?php echo renderLeaf($id, $nodes_by_id); ?>
              <?php endforeach; ?>
            </ul>
          </li>
        </ul>
      </div>
    </div>
  </div>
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
