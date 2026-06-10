async function loadGraphData() {
  const response = await fetch('./data.json');
  if (!response.ok) {
    throw new Error(`Can not load data.json: ${response.status}`);
  }
  return response.json();
}

function getCssVariable(name) {
  return getComputedStyle(document.documentElement).getPropertyValue(name).trim();
}

function applyNodeStyles(nodes) {
  const activeBackground = getCssVariable('--active-bg');
  const activeBorder = getCssVariable('--active-border');
  const inactiveBackground = getCssVariable('--inactive-bg');
  const inactiveBorder = getCssVariable('--inactive-border');

  return nodes.map(node => {
    const nodeSize = 24 / (node?.level || 1);
    const styledNode = {
      ...node,
      size: nodeSize
    };

    if (styledNode.active) {
      styledNode.color = {
        background: activeBackground,
        border: activeBorder
      };
    } else {
      styledNode.color = {
        background: inactiveBackground,
        border: inactiveBorder
      };
      styledNode.url = null;
    }

    return styledNode;
  });
}

function createNetwork(container, nodes, edges) {
  const nodesMap = new Map(nodes.get().map(n => [n.id, n]));

  const edgesWithLength = edges.get().map(edge => {
    const targetNode = nodesMap.get(edge.to);
    const level = targetNode?.level || 1;
    const springLength = 128 - level * 48;

    return {
      ...edge,
      length: springLength,
    };
  });

  const options = {
    nodes: {
      font: { size: 12, color: getCssVariable('--text'), face: 'monospace' },
      borderWidth: 1,
    },
    edges: {
      color: getCssVariable('--inactive-border'),
      width: 1,
      arrows: { to: { enabled: false } }
    },
    physics: {
      enabled: true,
      stabilization: {
        enabled: true,
        iterations: 100,
      },
      minVelocity: 0.005,
      solver: 'barnesHut',
      barnesHut: { gravitationalConstant: -1500, centralGravity: 0.2, springLength: 256, damping: 0.9 }
    },
    interaction: {
      hover: true,
      tooltipDelay: 200,
    }
  };

  const edgesDataSet = new vis.DataSet(edgesWithLength);
  return new vis.Network(container, { nodes, edges: edgesDataSet }, options);
}

function attachClickHandler(network, dataset) {
  network.on('click', params => {
    if (params.nodes.length === 0) {
      return;
    }
    const nodeId = params.nodes[0];
    const node = dataset.get(nodeId);
    if (node && node.url && node.active) {
      window.location.href = node.url;
    }
  });
}

function attachHoverCursor(network, container) {
    network.on('hoverNode', () => {
        container.style.cursor = 'pointer';
    });
    network.on('blurNode', () => {
        container.style.cursor = 'default';
    });
}

async function initGraph() {
    try {
        const graphData = await loadGraphData();
        const styledNodes = applyNodeStyles(graphData.nodes);

        const nodes = new vis.DataSet(styledNodes);
        const edges = new vis.DataSet(graphData.edges);

        const container = document.getElementById('graph');
        const network = createNetwork(container, nodes, edges);
        attachClickHandler(network, nodes);
        attachHoverCursor(network, container);
    } catch (error) {
        console.error(error);
    }
}

document.addEventListener('DOMContentLoaded', initGraph);
