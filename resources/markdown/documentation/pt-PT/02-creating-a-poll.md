---
title: Criar uma votação
section: Conduzir uma votação
summary: Todas as definições do formulário, o que fazem, e quais não podem ser alteradas mais tarde.
---

Qualquer pessoa com sessão iniciada e endereço de email confirmado pode criar uma votação. É guardada
primeiro como **rascunho**, para poder acertar tudo antes de mais alguém a ver.

## O que está a ser decidido

O **título** é o que os participantes veem no painel, por isso faça dele uma pergunta que reconheçam:
«Onde deve ser o retiro da equipa?» é melhor do que «Retiro».

A **descrição** é contexto opcional, apresentado no topo da votação. Texto simples.

As **instruções** são opcionais e aparecem nos ecrãs de opções e de votação, e não na visão geral. Use-as
para as regras do exercício — «proponham um lugar cada», «ordenem por custo e não por preferência».

## Método de votação

Duas escolhas, descritas por completo em [Métodos de votação](/docs/voting-methods).

- **Ordenação por preferência** — os participantes ordenam todas as opções, da melhor para a pior.
- **Aprovação** — os participantes selecionam as opções que aprovam. Você define um máximo.

> O método de votação **não pode mudar depois de registado o primeiro boletim.** Os boletins existentes
> ficariam sem sentido. O formulário bloqueia o campo, e o servidor recusa a alteração mesmo que o
> formulário seja reenviado.

O **máximo de opções que um participante pode aprovar** aparece apenas nas votações por aprovação e tem de
ser pelo menos um. Dois ou três funcionam bem; definir um transforma a votação numa escolha única.

## Quem acrescenta as opções

- **Só eu acrescento opções.** Escreve a lista completa. Os participantes apenas votam.
- **Os participantes podem acrescentar opções.** Qualquer pessoa que chegue à votação pode propor opções
  enquanto a recolha estiver aberta.

Pode acrescentar opções em qualquer dos modos, incluindo enquanto a votação ainda é um rascunho.

**Aprovo as sugestões antes de alguém poder votar nelas** só aparece no segundo modo. Com esta opção
ativa, tudo o que um participante propuser fica à sua espera: mais ninguém o vê e não entra no boletim
enquanto não o aceitar. As opções que acrescentar ficam sempre ativas — a definição diz respeito ao que
as outras pessoas acrescentam. Ver [Recolha de opções](/docs/collecting-options).

## Acesso

- **Pública** — qualquer pessoa pode consultar a votação, e qualquer pessoa com conta confirmada pode
  participar.
- **Privada** — apenas as pessoas que convidar a podem ver ou participar. Consulte
  [Votações privadas e convites](/docs/private-polls).

**Listar esta votação no diretório público** aparece apenas nas votações públicas e é uma questão segunda e
mais restrita do que a visibilidade. Deixe desativado e a votação é partilhada apenas por ligação: pode ser
consultada por quem receber a ligação, mas não é divulgada em nenhum lugar. Ative e passa a aparecer no
[diretório público](/polls) para qualquer pessoa encontrar. Uma votação privada nunca é listada, seja o que
for que esteja definido — consulte [Encontrar votações](/docs/browsing-polls).

Numa votação privada, procure pessoas por nome ou endereço de email e selecione-as. São notificadas assim
que guardar.

**O número máximo de participantes** é opcional. Quando é atingido, ninguém mais consegue entrar — embora
todos os que já entraram continuem a poder votar.

## Calendário

Quatro momentos, que têm de seguir esta ordem:

```
abertura da recolha de opções
    ≤ fecho da recolha de opções
    ≤ abertura da votação
    < fecho da votação
```

A recolha pode abrir imediatamente. O formulário rejeita qualquer outra ordem com uma mensagem que nomeia o
problema.

O **fuso horário** é definido por votação. Introduz datas nele e os participantes veem datas nele, com o
fuso indicado por baixo para não haver ambiguidade. Internamente tudo é guardado em UTC, pelo que uma
votação que atravesse uma mudança de hora se comporta corretamente.

## Regras de participação

| Definição | Efeito quando ativa |
| --- | --- |
| **Publicar resultados automaticamente ao encerrar a votação** | O resultado aparece no momento em que a votação termina. Desative para o publicar você mesmo. |
| **Os participantes podem alterar o boletim até ao encerramento** | Quem vota pode revê-lo. Desative e o primeiro boletim é definitivo. |
| **Os participantes podem editar ou retirar a sua própria opção** | Apenas enquanto a recolha estiver aberta, e apenas a sua. |
| **Mostrar quem submeteu cada opção** | Os nomes aparecem junto às opções. Desative para propostas cegas. |
| **Manter os resultados anónimos** | Ativo por predefinição. Os resultados mostram apenas totais. Desative e a página de resultados lista quem participou e se votou — nunca como. |

## Guardar e publicar

Guardar cria um **rascunho**. Nada está visível para outras pessoas e nenhuma notificação é enviada.

Na página de gestão da votação pode depois rever as definições num resumo legível, acrescentar opções, copiar
a ligação para participantes e, quando estiver pronto, **publicar**. Publicar move a votação para a recolha
de opções e torna-a acessível.

## O que pode alterar depois

| | Rascunho | Recolha de opções | Votação e adiante |
| --- | --- | --- | --- |
| Título, descrição, instruções | sim | sim | sim |
| Método de votação | sim | sim, até ao primeiro boletim | não |
| Acesso, divulgação e convites | sim | sim | sim, apenas convites |
| Calendário | sim | sim | apenas a data de fecho |
| Opções | sim | sim | não |
| Regras de participação | sim | sim | sim |

Só um **rascunho** pode ser eliminado. Depois de uma votação ser publicada, cancele-a em vez disso — isso
encerra-a em definitivo, preservando o registo e todos os boletins.
