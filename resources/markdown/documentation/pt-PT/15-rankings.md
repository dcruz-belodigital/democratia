---
title: Classificações
section: Pontos e classificações
summary: Como a tabela pública é ordenada, como os empates são apresentados e como ficar fora dela.
---

A [página de classificações](/rankings) lista as pessoas pelos pontos que ganharam. É pública: qualquer
pessoa a pode consultar sem conta.

Mostra um **nome**, um **total de pontos**, uma **posição** e um pequeno resumo de atividade — quantos
votos registados, quantas votações organizadas. Não mostra mais nada. Endereços de email nunca são
apresentados, nem qualquer indicação sobre em que votações alguém participou.

## Períodos

Quatro vistas da mesma tabela:

- **Desde sempre** — todos os pontos já ganhos. É a predefinição.
- **Este ano**, **este mês**, **esta semana** — apenas os pontos ganhos nesse intervalo.

Um período conta as transações que lhe pertencem, incluindo as reversões. Quem recebeu pontos que foram
revertidos no mesmo mês fica a zero nesse mês e não aparece.

Uma conta sem pontos no período escolhido é deixada de fora, em vez de listada a zero.

## Totais iguais partilham a posição

A ordenação é do tipo *competição*: duas pessoas com o mesmo total ocupam a mesma posição, e o total
diferente seguinte salta a posição que elas consumiram.

```text
1.  Ana        50 pontos
2.  Rui        30 pontos
2.  Beatriz    30 pontos
4.  Tomás      10 pontos
```

Neste exemplo não existe terceiro lugar, porque duas pessoas ocupam o segundo. As linhas são impressas
numa ordem estável para que a página não se reorganize a cada carregamento, mas essa ordem é apenas
apresentação — não desfaz o empate, e ambas as linhas mostram o mesmo número.

As posições mantêm-se corretas entre páginas. A primeira linha da página dois é numerada pelo número de
pessoas que a superam, não pela sua posição na lista, pelo que um empate que atravessa a fronteira entre
páginas continua a mostrar um único número.

## Ficar fora da tabela

Qualquer conta pode sair das classificações públicas, em **Definições → Privacidade**.

Enquanto estiver oculto:

- **As outras pessoas não o conseguem ver** — nem a navegar, nem a pesquisar o seu nome, nem a mudar o
  período, nem a avançar até ao fim das páginas.
- **Mantém todos os pontos.** Sair é uma definição de apresentação; não toca no registo.
- **Continua a ver a sua própria posição.** A página mostra-lhe a posição que ocuparia, contada face à
  tabela real e não fingindo que as pessoas à sua frente não existem.

As contas novas aparecem por predefinição, o que é indicado na própria página. Pode desativar antes de
ganhar qualquer ponto, e voltar a ativar mais tarde; em nenhum dos casos se perde algo.

## Por que razão é pública

Um sistema de pontos cujos resultados ninguém pode inspecionar não é transparente. Publicar a tabela é o
que torna verificáveis as regras descritas em [Pontos](/docs/points): se um total parecer impossível para
a atividade que o sustenta, isso fica visível em vez de escondido.

O custo disso é um nome e um número serem públicos, e é por isso que a opção de sair existe e que nada
além de um nome e de um número é mostrado.
