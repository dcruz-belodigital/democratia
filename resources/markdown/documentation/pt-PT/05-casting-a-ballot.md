---
title: Registar um voto
section: Conduzir uma votação
summary: O que quem vota vê, o que um comprovativo prova, e por que razão um duplo clique não produz dois boletins.
---

A votação abre à hora definida pelo organizador, ou mais cedo se ele a iniciar manualmente. Até lá, a
página da votação mostra o calendário e uma contagem decrescente, mas nenhum botão para votar.

## Votar

Abra a votação e escolha **Começar a votar**. Aparece a interface de ordenação ou de aprovação descrita em
[Métodos de votação](/docs/voting-methods), juntamente com as instruções que o organizador tenha escrito.

Submeter leva-o a um **comprovativo**.

## O comprovativo

O comprovativo confirma que o seu boletim foi registado, mostra-lho de volta e indica se ainda o pode
alterar.

Não contém **totais de nenhum tipo**. Nem uma tabela, nem uma contagem, nem um elemento escondido para ser
revelado mais tarde. Se os resultados não foram publicados, o comprovativo di-lo e não oferece qualquer
ligação para eles.

Pode voltar a ele em qualquer momento, pelo seu painel ou pela própria votação.

## Alterar o seu boletim

Se o organizador permitiu alterações, pode revê-lo até ao encerramento da votação. Reabrir o ecrã de
votação carrega o boletim existente, pelo que está a editar e não a começar de novo.

Se não permitiu, o primeiro boletim é definitivo e o ecrã de votação encaminha-o para o comprovativo.

Em qualquer dos casos, a edição substitui o boletim completo numa única transação. Nunca existe um momento
em que metade da sua antiga ordenação esteja ao lado de metade da nova.

## Um boletim por participante

Cada participante pode ter exatamente um boletim por votação. Isto é garantido por uma restrição de
unicidade na base de dados, e não apenas pelo código, pelo que se mantém independentemente de como os
pedidos chegam.

**Um duplo clique não cria dois boletins.** Se duas submissões correrem realmente em paralelo, a base de
dados rejeita a segunda inserção e a aplicação conclui-a como uma edição do boletim criado pela primeira.
O resultado é o mesmo de clicar uma vez.

## Quem pode votar

- **Votação pública.** Qualquer pessoa com a ligação, com sessão iniciada e endereço de email confirmado.
- **Votação privada.** Apenas as pessoas convidadas, com sessão iniciada e endereço de email confirmado.

Consultar uma votação pública não exige conta; votar nela exige. Consulte
[Contas e participação](/docs/accounts-and-participation).

O organizador pode votar na sua própria votação. O seu boletim é um boletim como qualquer outro e não lhe
dá acesso antecipado ao resultado.

## O que acontece quando a votação encerra

A votação encerra à hora agendada, ou quando o organizador a encerra antecipadamente. Depois disso:

- Não há novos boletins, nem alterações aos existentes.
- O resultado existe mas ninguém o consegue ver, incluindo o organizador.
- Se a votação publica automaticamente, os resultados aparecem de imediato. Caso contrário, aparecem
  quando o organizador os publicar.

Se o seu acesso a uma votação privada for revogado depois de ter votado, **o seu boletim mantém-se e
continua a contar.** Perde o acesso à votação e não pode alterar o boletim, mas ele não é apagado —
removê-lo permitiria a um organizador alterar um resultado retirando votantes.
