<?php
// Stateless, read-only MCP Streamable HTTP endpoint. No sessions or stored data.
header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');
header('X-Content-Type-Options: nosniff');
$method = $_SERVER['REQUEST_METHOD'] ?? 'GET';
if ($method !== 'POST') { header('Allow: POST'); http_response_code(405); echo json_encode(['error'=>'Use HTTP POST with a JSON-RPC MCP request.']); exit; }
if ((int)($_SERVER['CONTENT_LENGTH'] ?? 0) > 65536) { http_response_code(413); exit; }
$raw = file_get_contents('php://input', false, null, 0, 65537);
$r = json_decode($raw, true);
function respond($id, $result = null, $error = null) { echo json_encode(['jsonrpc'=>'2.0','id'=>$id] + ($error ? ['error'=>$error] : ['result'=>$result]), JSON_UNESCAPED_SLASHES); exit; }
if (json_last_error() !== JSON_ERROR_NONE) { respond(null, null, ['code'=>-32700,'message'=>'Parse error']); }
if (!is_array($r) || ($r['jsonrpc'] ?? '') !== '2.0' || !is_string($r['method'] ?? null)) { respond(null, null, ['code'=>-32600,'message'=>'Invalid Request']); }
if (!array_key_exists('id', $r)) { http_response_code(202); exit; }
$id = $r['id'];
$p = $r['params'] ?? [];
if (!is_array($p)) { respond($id, null, ['code'=>-32602,'message'=>'Invalid params']); }
$data = json_decode(file_get_contents(__DIR__.'/assets/portfolio.json'), true);
$empty = ['type'=>'object','properties'=>(object)[],'additionalProperties'=>false];
$tools = [
 ['name'=>'get_portfolio_profile','description'=>'Read the published engineer biography, CV and contact/profile links.','inputSchema'=>$empty,'annotations'=>['readOnlyHint'=>true,'destructiveHint'=>false,'openWorldHint'=>false]],
 ['name'=>'search_portfolio_projects','description'=>'Find published portfolio project summaries and real detail URLs; coming-soon pages are labeled.','inputSchema'=>['type'=>'object','properties'=>['query'=>['type'=>'string','description'=>'Optional case-insensitive name or description search.','maxLength'=>200]],'additionalProperties'=>false],'annotations'=>['readOnlyHint'=>true,'destructiveHint'=>false,'openWorldHint'=>false]]
];
$resources = [ ['uri'=>'https://zulfihuda.com/index.md','name'=>'homepage','description'=>'Markdown representation of the portfolio homepage.','mimeType'=>'text/markdown'], ['uri'=>'https://zulfihuda.com/llms.txt','name'=>'llms','description'=>'Portfolio guide and important links.','mimeType'=>'text/plain'] ];
switch ($r['method']) {
 case 'initialize':
  $requested=$p['protocolVersion'] ?? '';
  respond($id, ['protocolVersion'=>in_array($requested, ['2025-03-26','2025-06-18','2025-11-25'], true) ? $requested : '2025-03-26','capabilities'=>['tools'=>['listChanged'=>false],'resources'=>['subscribe'=>false,'listChanged'=>false]],'serverInfo'=>['name'=>'zulfihuda-portfolio','version'=>'1.0.0'],'instructions'=>'Read-only personal portfolio. No messaging, booking or data mutation.']);
 case 'ping': respond($id, (object)[]);
 case 'tools/list': respond($id, ['tools'=>$tools]);
 case 'resources/list': respond($id, ['resources'=>$resources]);
 case 'resources/read':
  foreach ($resources as $resource) { if (($p['uri'] ?? '') === $resource['uri']) { respond($id, ['contents'=>[['uri'=>$resource['uri'],'mimeType'=>$resource['mimeType'],'text'=>file_get_contents(__DIR__.($resource['name']==='homepage' ? '/index.md' : '/llms.txt'))]]]); } }
  respond($id, null, ['code'=>-32602,'message'=>'Unknown resource URI']);
 case 'tools/call':
  $args=$p['arguments'] ?? [];
  if (!is_array($args)) { respond($id, null, ['code'=>-32602,'message'=>'Arguments must be an object']); }
  if (($p['name'] ?? '') === 'get_portfolio_profile' && !$args) { $result=$data['profile']; }
  elseif (($p['name'] ?? '') === 'search_portfolio_projects' && !array_diff(array_keys($args), ['query']) && is_string($args['query'] ?? '') && strlen($args['query'] ?? '') <= 200) {
   $query=$args['query'] ?? ''; $result=array_values(array_filter($data['projects'], fn($project)=>$query==='' || stripos($project['name'].' '.$project['description'],$query)!==false));
  } else { respond($id, null, ['code'=>-32602,'message'=>'Unknown tool or invalid arguments']); }
  respond($id, ['content'=>[['type'=>'text','text'=>json_encode($result, JSON_UNESCAPED_SLASHES)]],'isError'=>false]);
 default: respond($id, null, ['code'=>-32601,'message'=>'Method not found']);
}
