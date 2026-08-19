---
title: Resultados
section: Conduzir uma votação
summary: O que a página de resultados mostra, como o segredo é garantido antes da publicação, e como exportar.
---

Os resultados não estão disponíveis até a votação atingir o estado **resultados publicados**. Isto aplica-se
a todos, incluindo a pessoa que criou a votação.

## Antes da publicação

- A página de resultados devolve um erro de autorização, tanto para participantes como para o organizador.
- Não é apresentada qualquer ligação ou botão de resultados em nenhum lugar.
- Nenhuma página contém marcação de resultados escondida à espera de ser revelada.
- Os totais nem sequer são calculados. Enquanto a votação não estiver publicada, qualquer pedido dos
  totais é recusado, pelo que nenhuma página consegue expor um número por engano.

O que o organizador **pode** ver durante a votação é a participação: quantas pessoas foram convidadas,
quantas entraram e quantas submeteram um boletim. A afluência não é secreta; o que as pessoas escolheram é.

## Publicar

Automaticamente, no momento em que a votação encerra, se tiver sido configurada assim — ou manualmente, a
partir da página de gestão da votação.

A publicação é anunciada a todos os que podem ver a votação, no idioma de cada um, através da caixa de
entrada na aplicação e por email.

## O que a página de resultados mostra

**O vencedor**, ou os vencedores empatados com uma nota a explicar que o empate é real e não foi desfeito
arbitrariamente.

**Um resumo** que distingue três números diferentes, fáceis de confundir:

| | Significado |
| --- | --- |
| Pessoas convidadas | apenas em votações privadas: a quantas foi dado acesso |
| Participantes | quantas abriram um boletim ou contribuíram com uma opção |
| Boletins submetidos | quantas votaram efetivamente |

**Uma tabela** com todas as opções e a respetiva pontuação. Nas votações ordenadas são pontos de Borda e
contagens de primeiros lugares; nas votações por aprovação são o número de aprovações e a proporção de
boletins. Cada linha traz também uma barra que mostra a pontuação como proporção da do vencedor.

**Nas votações ordenadas, uma tabela de distribuição** que mostra quantos boletins colocaram cada opção em
cada posição. É aqui que se vê se um vencedor foi amplamente apreciado ou apenas menos rejeitado.

**Para o organizador, o detalhe do desempate**: que posição separou cada par de opções de outro modo iguais,
ou que nada as conseguiu separar.

## Anonimato

Os resultados anónimos são a predefinição, e a página de resultados indica que modo está em vigor.

- **Anónimos.** Apenas totais. Nada liga uma pessoa a uma escolha.
- **Não anónimos.** A página lista adicionalmente quem participou e se votou — **nunca como votou.** Os
  boletins individuais nunca são mostrados a ninguém a não ser ao seu próprio autor.

Os participantes são identificados a partir da conta, pelo que um perfil renomeado é refletido aqui. Quem
participou antes de as contas serem exigidas aparece com o nome que escolheu, assinalado claramente como tal
em vez de ser apresentado como membro da plataforma. Nenhum token de identidade é apresentado em lugar
algum.

## Reprodutibilidade

Os resultados são recalculados a partir dos boletins guardados sempre que a página é pedida. Nada é posto em
cache e nenhum total é armazenado, pelo que os números não se conseguem afastar dos boletins que os
produziram. Peça a mesma votação duas vezes e obtém a mesma resposta.

## Exportação em CSV

O organizador pode exportar o resultado final em CSV, transmitido em vez de montado em memória:

- Um bloco de metadados: título da votação, método de votação, boletins submetidos, participantes,
  número de convidados, data e hora de publicação.
- Uma linha por opção: posição, assunto, descrição, pontuação, primeiros lugares ou proporção de boletins,
  e se houve empate.

A exportação é autorizada como tudo o resto — apenas o organizador, e apenas depois da publicação. Os
cabeçalhos das colunas seguem o idioma da interface.

## Retirar resultados

Um organizador pode retirar resultados já publicados. A votação volta ao estado encerrado e a página de
resultados deixa de estar disponível.

Duas ressalvas honestas. Primeira: retirar desliga também a publicação automática — caso contrário a votação
publicar-se-ia de novo momentos depois. Segunda: quem já viu o resultado, já o viu. Retirar remove o acesso;
não desfaz o que foi visto.
