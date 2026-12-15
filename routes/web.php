<?php
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Blade;

/*
|--------------------------------------------------------------------------
| Calculadora de Preço Final
|
| Conceitos PHP demonstrados:
|   - Funções com tipo de retorno definido (float, array)
|   - Parâmetros com valor padrão (desconto = 0, aplicarImposto = true)
|   - Argumentos nomeados (PHP 8+)
|   - number_format() para formatação monetária
|--------------------------------------------------------------------------
*/

Route::match(['GET', 'POST'], '/preco', function (Request $request) {
  echo date('Y-m-d H:i:s'); 
// Imprime a data e hora atual no formato AAAA-MM-DD HH:MM:SS
  //echo mb_strtoupper('Olá Mundo!','UTF-8'); //retorna "OLÁ MUNDO!"
exit();

    // ── Funções ───────────────────────────────────────────────────────────

    // Função com tipo de retorno float e parâmetros com valor padrão
    function calcularPrecoFinal(float $preco, float $desconto = 0, bool $aplicarImposto = true): float
    {
        $precoComDesconto = $preco - ($preco * $desconto);

        if ($aplicarImposto) {
            $precoComDesconto += $precoComDesconto * 0.1; // Imposto de 10%
        }

        return $precoComDesconto;
    }

    // Procedimento adaptado: retorna array em vez de usar echo (compatível com Blade)
    function detalhesCompra(string $produto, float $preco, int $quantidade): array
    {
        return [
            'produto'    => $produto,
            'unitario'   => $preco,
            'quantidade' => $quantidade,
            'total'      => $preco * $quantidade,
        ];
    }

    // ── Processar formulário ──────────────────────────────────────────────

    $inputs    = $request->only(['produto', 'preco', 'quantidade', 'desconto', 'imposto']);
    $resultado = null;
    $erro      = null;

    if ($request->isMethod('POST')) {

        $produto    = trim($inputs['produto'] ?? '');
        $preco      = (float) str_replace(',', '.', $inputs['preco'] ?? '');
        $quantidade = (int) ($inputs['quantidade'] ?? 1);
        $desconto   = (float) ($inputs['desconto'] ?? 0) / 100; // ex: 20 → 0.20
        $imposto    = isset($inputs['imposto']);                  // checkbox

        if ($produto === '' || $preco <= 0 || $quantidade <= 0) {
            $erro = 'Preencha produto, preço e quantidade corretamente.';
        } else {

            // Passo a passo do cálculo para exibir na tela
            $valorDesconto     = $preco * $desconto;
            $precoAposDesconto = $preco - $valorDesconto;
            $valorImposto      = $imposto ? $precoAposDesconto * 0.1 : 0;
            $precoFinal        = $precoAposDesconto + $valorImposto;

            // Chamada com argumentos posicionais
            $precoComImposto = calcularPrecoFinal($preco, $desconto, true);

            // Chamada com argumentos nomeados (PHP 8+)
            $precoSemImposto = calcularPrecoFinal(
                preco: $preco,
                aplicarImposto: false,
                desconto: $desconto
            );

            // Chamada com a opção escolhida pelo usuário
            $precoFinalCalc = calcularPrecoFinal(
                preco: $preco,
                desconto: $desconto,
                aplicarImposto: $imposto
            );

            $resultado = [
                'detalhes'         => detalhesCompra($produto, $precoFinalCalc, $quantidade),
                'precoOriginal'    => $preco,
                'descontoPercent'  => $desconto * 100,
                'valorDesconto'    => $valorDesconto,
                'precoAposDesconto'=> $precoAposDesconto,
                'aplicouImposto'   => $imposto,
                'valorImposto'     => $valorImposto,
                'precoFinal'       => $precoFinalCalc,
                'totalGeral'       => $precoFinalCalc * $quantidade,
                'precoComImposto'  => $precoComImposto,
                'precoSemImposto'  => $precoSemImposto,
            ];
        }
    }

    // ── View inline com Blade::render() ──────────────────────────────────

    $html = Blade::render('
<!DOCTYPE html>
<html lang="pt-BR">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>Calculadora de Preço</title>

<style>*,*::before,*::after{box-sizing:border-box;margin:0;padding:0}body{font-family:sans-serif;max-width:520px;margin:40px auto;padding:0 20px 60px;color:#28251d}h1{font-size:1.25rem;margin-bottom:4px}.sub{font-size:.82rem;color:#888;margin-bottom:24px}code{background:#f0ede8;padding:1px 6px;border-radius:4px;font-size:.82em}form{display:flex;flex-direction:column;gap:14px}.field{display:flex;flex-direction:column;gap:5px}.row-2{display:grid;grid-template-columns:1fr 1fr;gap:14px}label{font-size:.82rem;font-weight:600;color:#555}input[type=text],input[type=number]{width:100%;padding:10px 12px;border:2px solid #ccc;border-radius:6px;font-size:1rem;font-family:inherit}input:focus{outline:none;border-color:#01696f}.checkbox-row{display:flex;align-items:center;gap:8px;padding:10px 12px;background:#f9f8f5;border:2px solid #ccc;border-radius:6px;cursor:pointer}.checkbox-row input{width:16px;height:16px;cursor:pointer;accent-color:#01696f}.checkbox-row label{font-size:.95rem;color:#333;font-weight:500;margin:0;cursor:pointer}button{padding:12px;background:#01696f;color:#fff;border:none;border-radius:6px;font-size:1rem;cursor:pointer}button:hover{background:#0c4e54}.erro{color:#a12c7b;font-size:.9rem}.card{margin-top:28px;border:1px solid #ddd;border-radius:8px;overflow:hidden}.card-header{background:#f0ede8;padding:14px 16px;display:flex;justify-content:space-between;align-items:center}.produto-nome{font-weight:700;font-size:1.05rem}.total-val{font-family:monospace;font-size:1.5rem;font-weight:700;color:#01696f}.steps{padding:14px 16px;border-bottom:1px solid #eee;display:flex;flex-direction:column;gap:8px}.step{display:flex;justify-content:space-between;align-items:center;font-size:.92rem}.step .label{color:#666}.step .valor{font-family:monospace;font-weight:600}.step.desconto .valor{color:#a12c7b}.step.imposto .valor{color:#964219}.step.final .valor{color:#01696f;font-size:1.05rem}.step-divider{border:none;border-top:1px dashed #ddd;margin:2px 0}table{width:100%;border-collapse:collapse}th,td{padding:10px 16px;text-align:left;border-bottom:1px solid #eee;font-size:.9rem}th{font-size:.72rem;text-transform:uppercase;color:#999}tr:last-child td{border-bottom:none}.mono{font-family:monospace}.tag{display:inline-block;font-size:.68rem;font-weight:700;padding:2px 7px;border-radius:99px;margin-left:6px;vertical-align:middle}.tag-pos{background:#cedcd8;color:#01696f}.tag-named{background:#e9e0c6;color:#8a5b00}.code-block{margin-top:14px;background:#f9f8f5;border-radius:8px;padding:14px 16px;font-size:.8rem;color:#555;border:1px solid #eee}.code-block strong{color:#333;display:block;margin-bottom:8px}.code-block code{background:none;display:block;margin-bottom:6px;line-height:1.6;font-size:.8rem;white-space:pre-wrap}.code-block code:last-child{margin-bottom:0}</style>

</head>
<body>

<h1>🛒 Calculadora de Preço Final</h1>
<p class="sub">
  Demonstra: funções tipadas · parâmetros padrão · <code>argumentos nomeados (PHP 8+)</code> · retorno <code>void</code>
</p>

<form method="POST" action="/preco">
  @csrf

  <div class="field">
    <label for="produto">Produto</label>
    <input type="text" id="produto" name="produto"
           placeholder="Ex: Notebook" value="{{ $inputs[\'produto\'] ?? \'\' }}">
  </div>

  <div class="row-2">
    <div class="field">
      <label for="preco">Preço unitário (R$)</label>
      <input type="number" id="preco" name="preco" min="0.01" step="0.01"
             placeholder="500.00" value="{{ $inputs[\'preco\'] ?? \'\' }}">
    </div>
    <div class="field">
      <label for="quantidade">Quantidade</label>
      <input type="number" id="quantidade" name="quantidade" min="1" step="1"
             placeholder="1" value="{{ $inputs[\'quantidade\'] ?? 1 }}">
    </div>
  </div>

  <div class="field">
    <label for="desconto">Desconto (%)</label>
    <input type="number" id="desconto" name="desconto" min="0" max="100" step="1"
           placeholder="0" value="{{ $inputs[\'desconto\'] ?? 0 }}">
  </div>

  <div class="checkbox-row">
    <input type="checkbox" id="imposto" name="imposto" value="1"
           {{ isset($inputs[\'imposto\']) ? \'checked\' : \'\' }}>
    <label for="imposto">Aplicar imposto de 10%</label>
  </div>

  @if($erro)
    <p class="erro">{{ $erro }}</p>
  @endif

  <button type="submit">Calcular</button>
</form>

@if($resultado)
<div class="card">

  <div class="card-header">
    <span class="produto-nome">{{ $resultado[\'detalhes\'][\'produto\'] }}</span>
    <span class="total-val">
      R$ {{ number_format($resultado[\'totalGeral\'], 2, \',\', \'.\') }}
    </span>
  </div>

  {{-- Passo a passo do cálculo --}}
  <div class="steps">
    <div class="step">
      <span class="label">Preço original</span>
      <span class="valor">R$ {{ number_format($resultado[\'precoOriginal\'], 2, \',\', \'.\') }}</span>
    </div>

    @if($resultado[\'descontoPercent\'] > 0)
    <div class="step desconto">
      <span class="label">− Desconto ({{ number_format($resultado[\'descontoPercent\'], 0) }}%)</span>
      <span class="valor">− R$ {{ number_format($resultado[\'valorDesconto\'], 2, \',\', \'.\') }}</span>
    </div>
    <div class="step">
      <span class="label">Após desconto</span>
      <span class="valor">R$ {{ number_format($resultado[\'precoAposDesconto\'], 2, \',\', \'.\') }}</span>
    </div>
    @endif

    @if($resultado[\'aplicouImposto\'])
    <div class="step imposto">
      <span class="label">+ Imposto (10% sobre R$ {{ number_format($resultado[\'precoAposDesconto\'], 2, \',\', \'.\') }})</span>
      <span class="valor">+ R$ {{ number_format($resultado[\'valorImposto\'], 2, \',\', \'.\') }}</span>
    </div>
    @endif

    <hr class="step-divider">

    <div class="step final">
      <span class="label"><strong>Preço unitário final</strong></span>
      <span class="valor">R$ {{ number_format($resultado[\'precoFinal\'], 2, \',\', \'.\') }}</span>
    </div>
    <div class="step final">
      <span class="label"><strong>Total (× {{ $resultado[\'detalhes\'][\'quantidade\'] }})</strong></span>
      <span class="valor">R$ {{ number_format($resultado[\'totalGeral\'], 2, \',\', \'.\') }}</span>
    </div>
  </div>

  {{-- Comparativo das chamadas --}}
  <table>
    <thead>
      <tr><th>Chamada da função</th><th>Resultado</th></tr>
    </thead>
    <tbody>
      <tr>
        <td>
          Com imposto
          <span class="tag tag-pos">posicional</span>
        </td>
        <td class="mono">R$ {{ number_format($resultado[\'precoComImposto\'], 2, \',\', \'.\') }}</td>
      </tr>
      <tr>
        <td>
          Sem imposto
          <span class="tag tag-named">nomeado PHP 8</span>
        </td>
        <td class="mono">R$ {{ number_format($resultado[\'precoSemImposto\'], 2, \',\', \'.\') }}</td>
      </tr>
    </tbody>
  </table>

</div>

{{-- Bloco de código gerado --}}
<div class="code-block">
  <strong>Chamadas geradas pelo formulário:</strong>
  <code>// Argumentos posicionais
calcularPrecoFinal({{ $resultado[\'precoOriginal\'] }}, {{ number_format($resultado[\'descontoPercent\']/100, 2, \'.\', \'\') }}, true)
  → R$ {{ number_format($resultado[\'precoComImposto\'], 2, \',\', \'.\') }}</code>
  <code>// Argumentos nomeados (PHP 8+)
calcularPrecoFinal(
    preco: {{ $resultado[\'precoOriginal\'] }},
    aplicarImposto: false,
    desconto: {{ number_format($resultado[\'descontoPercent\']/100, 2, \'.\', \'\') }}
)  → R$ {{ number_format($resultado[\'precoSemImposto\'], 2, \',\', \'.\') }}</code>
</div>
@endif

</body>
</html>
    ', [
        'inputs'    => $inputs,
        'erro'      => $erro,
        'resultado' => $resultado,
    ]);

    return response($html)->header('Content-Type', 'text/html');
});

/*
|--------------------------------------------------------------------------
| Avaliador de Notas
|
| Conceitos PHP demonstrados:
|   - if / else
|   - Operador ternário
|   - switch / case
|   - match (PHP 8+)
|   - round()
|--------------------------------------------------------------------------
*/

Route::match(['GET', 'POST'], '/notas', function (Request $request) {

    function addOne(int &$num): int
    {
        $num = $num + 1;
        return $num;
    }
    $originalNum = 5;
    $newNum = addOne($originalNum);
    echo $originalNum; // saída: 5
    echo '<br>';
    echo $newNum; // saída: 6
exit();

    $nota      = null;
    $nota2      = null;
    $nota3      = null;
    $nota4      = null;
    $media      = null;
    $clima     = null;
    $resultado = null;
    $erro      = null;

    if ($request->isMethod('POST')) {

        $nota  = $request->input('nota');
        $nota2  = $request->input('nota');
        $nota3  = $request->input('nota');
        $nota4  = $request->input('nota');
        $clima = $request->input('clima');

        // Valida a nota
        if (!is_numeric($nota) || $nota < 0 || $nota > 10) {
            $erro = 'Digite uma nota válida entre 0 e 10.';
        } else {

            $nota  = (float) $nota;
            $nota2  = (float) $nota2;
            $nota3  = (float) $nota3;
            $nota4  = (float) $nota4;

            $media  = ($nota*2 + $nota2*2 + $nota3*3 + $nota4*3)/10;

            // round() — arredonda para inteiro
            $notaArredondada = round($media);
            $media = round($notaArredondada);

            // if / else — determina aprovação (mínimo 7)
            if ($notaArredondada >= 7) {
                $situacao = 'UEPAAAAAAAAAAAAA';
            } else {
                $situacao = 'AI QUE ODIOOOOOO';
            }

            // Operador ternário — mensagem motivacional
            $aprovado  = $notaArredondada >= 7;
            $mensagem  = $aprovado ? 'Não fez mais que sua obrigação' : 'Você é um completo inútil';

            // switch / case — conceito da nota
            switch ($notaArredondada) {
                case 10: $conceito = 'ALL PERFECT';    break;
                case 9:  $conceito = 'FULL COMBO';        break;
                case 8:  $conceito = 'SHOW CLEAR';    break;
                case 7:  $conceito = 'SHOW FINISH';          break;
                default: $conceito = 'SHOW FAIL'; break;
            }

            // match (PHP 8+) — atividade recomendada pelo clima
            $atividade = match($clima) {
                'ensolarado' => 'Chutar idosos na rua',
                'chuvoso'    => 'Transmitir leptospirose',
                'nublado'    => 'Iniciar o armageddon',
                default      => 'Gazear aula',
            };

            $resultado = [
                'nota'             => $nota,
                'nota2'             => $nota2,
                'nota3'             => $nota3,
                'nota4'             => $nota4,
                'media'             => $media,
                'notaArredondada'  => $notaArredondada,
                'aprovado'         => $aprovado,
                'situacao'         => $situacao,
                'mensagem'         => $mensagem,
                'conceito'         => $conceito,
                'clima'            => $clima,
                'atividade'        => $atividade,
            ];
        }
    }

    $html = Blade::render('
<!DOCTYPE html>
<html lang="pt-BR">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>💩 BOSTÍCULA DE PROJETO</title>

  <style>*,*::before,*::after{box-sizing:border-box;margin:0;padding:0}body{font-family:sans-serif;max-width:460px;margin:40px auto;padding:0 20px 60px;color:#28251d}h1{font-size:1.25rem;margin-bottom:4px}.sub{font-size:.82rem;color:#888;margin-bottom:24px}code{background:#f0ede8;padding:1px 6px;border-radius:4px;font-size:.82em}form{display:flex;flex-direction:column;gap:14px}.field{display:flex;flex-direction:column;gap:5px}label{font-size:.82rem;font-weight:600;color:#555}input[type=number],select{width:100%;padding:10px 12px;border:2px solid #ccc;border-radius:6px;font-size:1rem;font-family:inherit}input:focus,select:focus{outline:none;border-color:#01696f}button{padding:12px;background:#01696f;color:#fff;border:none;border-radius:6px;font-size:1rem;cursor:pointer}button:hover{background:#0c4e54}.erro{color:#a12c7b;font-size:.9rem}.card{margin-top:28px;border:1px solid #ddd;border-radius:8px;overflow:hidden}.card-top{padding:16px;display:flex;justify-content:space-between;align-items:center}.card-top.aprovado{background:#d4dfcc}.card-top.reprovado{background:#e0ced7}.nota-val{font-family:monospace;font-size:2.2rem;font-weight:700}.situacao{font-size:.8rem;font-weight:700;padding:4px 12px;border-radius:99px}.situacao.aprovado{background:#437a22;color:#fff}.situacao.reprovado{background:#a12c7b;color:#fff}table{width:100%;border-collapse:collapse}th,td{padding:10px 16px;text-align:left;border-bottom:1px solid #eee;font-size:.9rem}th{font-size:.72rem;text-transform:uppercase;color:#999}tr:last-child td{border-bottom:none}.tag{display:inline-block;font-size:.68rem;font-weight:700;padding:2px 7px;border-radius:99px;margin-left:6px;vertical-align:middle;background:#f0ede8;color:#666}.mensagem-val{font-style:italic;color:#444}.divider{border:none;border-top:1px solid #eee}.clima-row{background:#f9f8f5}</style>

  </head>
<body>

<h1>💩 Bostícula Avaliadora de Notas</h1>
<p class="sub">
  Demonstra: <code>if/else</code> · <code>ternário</code> · <code>switch</code> · <code>match (PHP 8+)</code> · <code>round()</code>
</p>

<form method="POST" action="/notas">
  @csrf

  <div class="field">
    <label for="nota">Nota (0 a 10)</label>
    <input type="number" id="nota" name="nota"
           min="0" max="10" step="0.1" placeholder="Ex: 7.5"
           value="{{ $nota }}">

    <label for="nota2">Nota2 (0 a 10)</label>
    <input type="number" id="nota2" name="nota2"
           min="0" max="10" step="0.1" placeholder="Ex: 7.5"
           value="{{ $nota2 }}">

    <label for="nota3">Nota3 (0 a 10)</label>
    <input type="number" id="nota3" name="nota3"
           min="0" max="10" step="0.1" placeholder="Ex: 7.5"
           value="{{ $nota3 }}">

    <label for="nota4">Nota4 (0 a 10)</label>
    <input type="number" id="nota4" name="nota4"
           min="0" max="10" step="0.1" placeholder="Ex: 7.5"
           value="{{ $nota4 }}">
  </div>

  <div class="field">
    <label for="clima">Clima hoje</label>
    <select id="clima" name="clima">
      <option value="ensolarado" {{ $clima === \'ensolarado\' ? \'selected\' : \'\' }}>☀️ Ensolarado</option>
      <option value="nublado"    {{ $clima === \'nublado\'    ? \'selected\' : \'\' }}>⛅ Nublado</option>
      <option value="chuvoso"    {{ $clima === \'chuvoso\'    ? \'selected\' : \'\' }}>🌧️ Chuvoso</option>
    </select>
  </div>

  @if($erro)
    <p class="erro">{{ $erro }}</p>
  @endif

  <button type="submit">Avaliar</button>
</form>

@if($resultado)
<div class="card">

  {{-- Cabeçalho --}}
  <div class="card-top {{ $resultado[\'aprovado\'] ? \'aprovado\' : \'reprovado\' }}">
    <div>
      <div style="font-size:.8rem; color:#555; margin-bottom:2px;">💩 Bostícula de Nota</div>
      <span class="media-val">{{ number_format($resultado[\'media\'], 1, \',\', \'\') }}</span>
    </div>
    <span class="situacao {{ $resultado[\'aprovado\'] ? \'aprovado\' : \'reprovado\' }}">
      {{ $resultado[\'situacao\'] }}
    </span>
  </div>

  <table>
    <thead>
      <tr><th>Detalhe</th><th>Valor</th><th>Estrutura</th></tr>
    </thead>
    <tbody>

      {{-- round() --}}
      <tr>
        <td>Nota arredondada</td>
        <td><strong>{{ $resultado[\'notaArredondada\'] }}</strong></td>
        <td><code>round()</code></td>
      </tr>

      {{-- if / else --}}
      <tr>
        <td>Situação</td>
        <td>{{ $resultado[\'situacao\'] }}</td>
        <td><code>if / else</code></td>
      </tr>

      {{-- Ternário --}}
      <tr>
        <td>Mensagem</td>
        <td class="mensagem-val">"{{ $resultado[\'mensagem\'] }}"</td>
        <td><code>ternário</code></td>
      </tr>

      {{-- switch --}}
      <tr>
        <td>Conceito</td>
        <td>{{ $resultado[\'conceito\'] }}</td>
        <td><code>switch</code></td>
      </tr>

      <tr class="clima-row">
        <td>Clima</td>
        <td>{{ ucfirst($resultado[\'clima\']) }}</td>
        <td rowspan="2"><code>match</code></td>
      </tr>
      <tr class="clima-row">
        <td>Atividade sugerida</td>
        <td>{{ $resultado[\'atividade\'] }}</td>
      </tr>

    </tbody>
  </table>

</div>
@endif

</body>
</html>
    ', [
        'nota'      => $nota,
        'nota2'      => $nota2,
        'nota3'      => $nota3,
        'nota4'      => $nota4,
        'media'      => $media,
        'clima'     => $clima ?? 'ensolarado',
        'erro'      => $erro,
        'resultado' => $resultado,
    ]);

    return response($html)->header('Content-Type', 'text/html');
});

Route::match(['GET', 'POST'], '/cpf', function (Request $request) {
//função array
$estante = array("Harry Potter", "Senhor dos Anéis", "Matrix", "PHP 8");
//ou
//$estante = ["Harry Potter", "Senhor dos Anéis", "Matrix", "PHP 8"];
print_r($estante); //saída do array
});

