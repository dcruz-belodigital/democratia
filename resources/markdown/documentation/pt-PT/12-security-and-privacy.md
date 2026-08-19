---
title: Segurança e privacidade
section: Referência
summary: O que está protegido, como, o que é guardado sobre você, e o que é conservado para sempre.
---

Esta página descreve o que a Democratia protege e, em igual medida, o que não protege. As duas coisas
importam.

## Contas e perfis

Cada conta é **membro** ou **administrador**. Os membros são donos das votações que criam e participam nas
votações para onde são convidados. Os administradores acedem além disso a todas as votações e gerem todas as
contas — mas não a totais não publicados, nem à urna de uma votação privada. O raciocínio está em
[Perfis e administração](/docs/roles-and-administration).

O perfil não pode ser concedido através de um formulário, de uma ligação ou de um endereço. Um administrador
é criado por outro administrador, na área de administração, ou por quem instalou a plataforma — e cada
alteração fica registada com o administrador que a fez.

O registo está aberto a qualquer pessoa e cria sempre um membro. As palavras-passe são cifradas e nunca
guardadas ou registadas de forma recuperável. Alterar a palavra-passe exige a atual.

**É exigido um endereço de email confirmado** para criar ou gerir uma votação e para votar. Até confirmar,
pode iniciar sessão e ver um aviso a pedi-lo. Consultar uma votação pública não é afetado: para isso não é
necessária conta nenhuma.

As tentativas de sessão falhadas são limitadas por endereço de email e por endereço IP, com uma mensagem clara
a indicar quanto tempo esperar. O mesmo se aplica ao registo, à reposição de palavra-passe, à submissão de uma
opção, à submissão de um boletim e à pesquisa de pessoas para convidar.

O identificador da sua sessão é regenerado quando inicia sessão e novamente quando a termina, pelo que um
identificador obtido antes do início não pode ser usado depois.

## Ligações das votações

A ligação de uma votação pública contém um identificador aleatório de 32 caracteres — cerca de 190 bits de
entropia, gerados por uma fonte criptográfica. Adivinhar um não é viável.

Os identificadores sequenciais da base de dados nunca aparecem numa ligação para participantes, e nenhum
segredo do organizador é colocado num endereço. As páginas de gestão são protegidas pela sua sessão mais uma
verificação de autorização em cada pedido, e não por um segredo no endereço.

Se uma ligação escapar, o organizador pode regenerá-la. O endereço antigo deixa de funcionar imediatamente.

## Autorização

Todas as ações são verificadas no servidor: consultar uma votação, editá-la, gerir opções, submeter uma opção,
gerir convites, participar, submeter ou editar um boletim, consultar resultados, exportar resultados,
regenerar a ligação e todas as transições do ciclo de vida.

As regras contemplam o organizador, um administrador, um participante convidado, um estranho com sessão
iniciada, um visitante sem conta, a fase da votação, o seu modo de acesso e se os resultados estão publicados.

Onde a linha é traçada está visível no código: as duas verificações que respondem a «isto pode ser consultado?»
aceitam um utilizador nulo, e todas as outras exigem um real — pelo que o Gate recusa um visitante sem conta
antes de a regra ser sequer avaliada.

**Um botão escondido não é um controlo.** Os botões são escondidos para manter a interface limpa; o servidor
recusa a ação de qualquer forma. Toda a matriz de autorização é testada diretamente e não através da interface.

## Segredo dos resultados

Os resultados são inacessíveis antes da publicação, e isso é garantido três vezes em separado para que nenhum
erro isolado consiga expor um número:

1. A regra de autorização recusa, **incluindo ao organizador**.
2. O código que calcula os totais recusa-se a correr para uma votação não publicada — pelo que nem um erro
   interno consegue calcular um.
3. Nenhuma página contém marcação de resultados escondida, e nenhuma ligação para resultados é apresentada.

O organizador pode ver a afluência durante a votação — quantos foram convidados, quantos entraram e quantos
votaram — mas nunca os totais das opções. Nem um administrador o pode: o segredo dos resultados é uma regra de
fase, pelo que se aplica a todos os perfis sem exceção.

## Integridade dos boletins

A base de dados, e não apenas a aplicação, garante:

- um boletim por participante em cada votação,
- uma preferência por opção num boletim ordenado,
- uma opção por posição num boletim ordenado,
- uma seleção por opção num boletim de aprovação,
- e que **uma opção a que algum boletim se refira não pode ser eliminada.**

Esta última é o que torna as opções verdadeiramente imutáveis depois de a votação começar. A aplicação também
recusa, mas é a base de dados que o torna impossível.

Há exatamente duas formas de ultrapassar isto, e nenhuma delas a contorna. Um organizador que recue o
calendário até à recolha de opções elimina todos os boletins da votação, às claras, depois de o confirmar e
com todos os participantes notificados. Um administrador que elimine de forma permanente uma votação
arquivada destrói os boletins juntamente com tudo o resto que ela continha. Em ambos os casos as opções
tornam-se removíveis porque os boletins já deixaram de existir — nunca enquanto existem. Ver
[O ciclo de vida de uma votação](/docs/poll-lifecycle).

Uma submissão com duplo clique produz um boletim, não dois, e não um erro.

## Segredo das votações privadas

A quem não foi convidado é dito que a votação **não existe**, e não que está proibido. «Proibido» confirmaria
que existe uma votação naquele endereço — que está a ser tomada uma decisão, e mais ou menos quando. Os
rascunhos comportam-se da mesma forma.

## O que é guardado sobre você

**Se tem conta:** nome, endereço de email, palavra-passe cifrada, idioma, aspeto, preferências de apresentação
e de classificações, o seu registo de pontos, e quais as votações que criou, para onde foi convidado e onde
participou.

**Se participou antes de as contas serem exigidas:** o nome que escolheu e um resumo SHA-256 de um token
aleatório cujo conteúdo original já não existe. É tudo. Sem endereço de email. Sem endereço IP. Sem impressão
digital do navegador. Sem agente de utilizador.

A Democratia **não** recolhe impressões digitais de navegadores e não usa endereços IP para identificar
participantes.

## O que é conservado, e por quanto tempo

**Os boletins são conservados indefinidamente.** Apagar um alteraria um resultado — possivelmente um já
publicado — e destruiria o registo de auditoria. Por isso um boletim submetido nunca é removido em silêncio.

**Revogar o acesso de alguém preserva o seu boletim** e deixa registado que foi preservado. A pessoa perde o acesso e
não o pode alterar. Apagá-lo permitiria a um organizador alterar um resultado retirando votantes.

**Cancelar uma votação preserva tudo.** Só um rascunho pode ser eliminado, e um rascunho não pode ter boletins.

**Os registos de atividade** documentam quem fez o quê e quando, além de identificadores e contagens. Nunca
contêm tokens de participantes, conteúdos de boletins ou totais de opções.

**O registo de pontos é apenas de adição.** Os pontos que deixam de ser válidos são revertidos com um
lançamento negativo correspondente, em vez de apagados, para que o saldo bata sempre certo. A nota interna que
documenta o motivo de uma reversão nunca é mostrada publicamente.

**Os registos nunca contêm** um token de participante em bruto nem qualquer total de votos antes da publicação.

**A eliminação de contas não está implementada**, e isto é uma lacuna assumida e não um descuido. Ser dono de
uma votação ou ter participado bloqueia a eliminação ao nível da base de dados, por desenho. Suportá-la
corretamente exige uma política de anonimização — substituir o nome, manter o boletim — e essa é uma decisão
que este lançamento não tomou.

## Segurança dos conteúdos

Tudo o que alguém escreve é escapado quando apresentado. Uma descrição que contenha `<script>` aparece como
texto. Nenhum HTML fornecido por utilizadores é interpretado, em lugar algum.

Todos os formulários que alteram estado incluem um token CSRF. Os cookies são HTTP-only e `SameSite=Lax`, e
seguros em produção. As mudanças de preferências devolvem-no apenas a uma página deste sítio, pelo que um
referenciador manipulado não o consegue encaminhar para outro lado.

## Comunicar um problema

Se encontrar um problema de segurança numa instalação da Democratia, comunique-o a quem a administra em vez de
o divulgar publicamente.
