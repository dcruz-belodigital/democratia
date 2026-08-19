---
title: Recolher opções
section: Conduzir uma votação
summary: Como as opções são reunidas, validadas, reordenadas, e por que ficam fixas quando a votação começa.
---

Uma opção é uma coisa em que as pessoas podem votar. Cada opção tem um **assunto** — um nome curto — e,
opcionalmente, uma **descrição** que explica por que merece um voto. Quem a submeteu é lido da respetiva
conta, nunca escrito à mão.

## Quem pode acrescentar opções

O modo de opções da votação decide isto.

**Só o organizador acrescenta opções.** Escreve a lista. Pode fazê-lo enquanto a votação ainda é um
rascunho, pelo que uma votação pode passar diretamente de rascunho a votação com a lista completa.

**Os participantes podem acrescentar opções.** Qualquer pessoa que chegue à votação pode propor opções, com
sessão iniciada, e apenas enquanto a recolha estiver aberta. Contribuir com a primeira opção associa-o
automaticamente à votação — não há passo separado — e a sugestão é atribuída ao nome do seu perfil. Nunca lhe
é pedido para escrever um nome ao lado dela.

O organizador pode sempre acrescentar opções em qualquer dos modos.

## Aprovar o que os participantes sugerem

Uma votação aberta aos participantes pode também exigir que o organizador aprove cada sugestão antes de
esta contar. Está desativado a não ser que o organizador o ative, e aplica-se apenas às sugestões de
outras pessoas — as opções do próprio organizador ficam ativas assim que são escritas.

Enquanto uma sugestão aguarda:

- só quem a fez e o organizador da votação a conseguem ver. Mais ninguém sabe que existe;
- não consta do boletim e não conta para as duas opções de que uma votação precisa para começar;
- quem a fez vê-a na página da votação, assinalada como pendente, para que uma sugestão nunca
  desapareça simplesmente dentro de um formulário.

O organizador aceita-a, ou não. A recusa pode levar um motivo curto e, em qualquer dos casos, quem fez a
sugestão é informado. Nada é eliminado: uma sugestão recusada, ou que ninguém chegou a ver, mantém o seu
lugar no registo da votação para o organizador e os administradores consultarem.

**A aprovação sobrevive à recolha.** As sugestões deixam de ser aceites no prazo de recolha, mas o
organizador pode continuar a aprovar o que já está na fila até ao momento em que a votação abre. A
partir daí as opções ficam fixas — pela mesma razão por que ficam fixas para todos os outros, porque um
boletim tem de significar o mesmo para quem vota primeiro e para quem vota por último.

**Tudo o que ainda aguardar quando a votação começa nunca chega a integrar a votação.** Se isso deixar
menos de duas opções aprovadas, a votação não começa, e o organizador é informado de quantas sugestões
estão à espera dele em vez de lhe ser mostrada uma contagem que ele vê que está errada.

Se o organizador voltar a desativar a definição, tudo o que ainda aguardava é aceite de imediato — a
definição desaparecer significa que nada precisa de aprovação. As recusas mantêm-se: desativar a
definição não desfaz uma decisão já tomada.

## Gerir opções como organizador

O ecrã de gestão lista todas as opções com um formulário de edição integrado e um botão para remover, além de
um painel de **ordem de apresentação** onde atribui a cada opção uma posição através de uma lista.

A ordem de apresentação afeta apenas o que os participantes veem antes de votar. Não tem efeito na pontuação
— a contagem de Borda usa as posições escolhidas por cada participante, não a ordem em que listou as coisas.

## Validação

O assunto é obrigatório; a descrição é opcional. Ambos são verificados além da simples presença:

- **Os espaços são compactados.** `"  Serra   da    Estrela  "` é guardado como `"Serra da Estrela"`.
- **Assuntos só com pontuação são rejeitados.** `"   "`, `"---"` e `"...!?"` não são nomes de opções. Um
  assunto tem de conter pelo menos uma letra ou dígito.
- **Uma descrição em branco passa a não existir.** Uma cadeia vazia, apenas espaços, ou nenhuma descrição são
  guardados da mesma forma, para que «sem descrição» tenha uma única representação em vez de três.
- **Quase-duplicados são recusados.** Maiúsculas, acentos e espaçamento são normalizados antes da comparação,
  pelo que `"serra DA estrela"` não ficará ao lado de `"Serra da Estrela"`. A comparação é por votação, pelo
  que o mesmo assunto noutra votação não é problema.
- **Aplicam-se limites de comprimento**: 160 caracteres para o assunto, 2000 para a descrição.
- **A autoria não pode ser fornecida.** Não existe campo de nome, e um nome ou identificador de utilizador
  enviado no pedido é descartado antes da validação — é lido da conta com sessão iniciada.

Tudo é escapado à saída. Uma descrição que contenha `<script>` é apresentada como texto — nunca é
interpretada como marcação.

## Editar e retirar

**O organizador** pode editar ou remover qualquer opção enquanto a votação for rascunho ou estiver a recolher
opções.

**Um participante** só pode editar ou retirar a sua própria opção se as três condições se verificarem:

1. a votação permite que os participantes editem opções,
2. a recolha continua aberta, e
3. é a opção que ele submeteu.

Qualquer outra pessoa que o tente obtém um erro de autorização, por qualquer via que use.

## As opções ficam fixas quando a votação começa

Assim que a votação abre, as opções tornam-se permanentes. Sem edições, sem remoções, sem adições — para
ninguém, incluindo o organizador.

Não é uma política que se possa esquecer. A base de dados é a garantia: as tabelas que guardam preferências
ordenadas e seleções de aprovação referem-se às opções com uma chave estrangeira `RESTRICT`, pelo que a
própria base de dados recusa eliminar uma opção a que algum boletim aponte.

A razão é simples. Um boletim diz «este participante colocou *aquela* opção em segundo». Altere ou apague a
opção e o boletim passa a ser uma afirmação sobre algo que já não existe, e o resultado publicado tornar-se-ia
inverificável.

## Mínimo de duas opções

A votação não pode abrir até a votação ter pelo menos duas opções. Uma escolha entre uma coisa não é uma
escolha.

Se a janela de votação chegar e a votação tiver menos de duas, **permanece** na recolha de opções e a página
de gestão explica por quê. Se toda a janela de votação decorrer sem opções suficientes, a votação encerra sem
boletins — uma votação que nunca aconteceu, registada honestamente em vez de descartada em silêncio.

## Prazos e contagens decrescentes

Tanto a página da votação como o cartão no painel mostram o próximo prazo como data absoluta no fuso horário
da votação, com uma contagem decrescente ao lado. A data absoluta é sempre gerada no servidor, pelo que está
lá independentemente de o JavaScript correr ou não.
