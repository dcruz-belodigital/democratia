---
title: Manter-se atualizado
section: Referência
summary: Como funciona o controlo de atualização, o que é reavaliado, e como as versões são identificadas.
---

A Democratia não atualiza páginas sozinha. Uma página mostra o que era verdade quando foi desenhada, e
diz quando isso foi. Para ver o que mudou desde então, prime atualizar.

## O controlo de atualização

As páginas que podem ficar desatualizadas enquanto as lê — uma votação, a sua coleção de votações —
têm um botão de atualizar junto ao título, além da hora da última atualização.

Premi-lo reavalia tudo, e não apenas o texto no ecrã:

- o estado da votação, incluindo um prazo que tenha passado desde que a página carregou
- se as opções estão abertas, e quais as opções que existem
- se pode votar, e se o seu boletim ainda pode ser alterado
- as contagens de participantes e de boletins
- se os resultados foram publicados
- **e as ações disponíveis para si**

Este último ponto é o que importa. Uma atualização que mudasse o texto do estado mas deixasse ficar um
botão **Votar** seria pior do que não haver atualização nenhuma: a página pareceria atual e depois
falharia quando a usasse. Por isso os botões são reavaliados juntamente com todo o resto, a partir do
mesmo estado.

## O que a atualização preserva

Atualizar não é o mesmo que recarregar, e preserva deliberadamente aquilo que um recarregamento
descartaria:

- os seus filtros, ordenação, modo de visualização e número de página
- tudo o que escreveu e ainda não guardou
- a sua posição na página

Pode atualizar a meio de escrever uma opção e não perde nada. As partes da página que aceitam texto
ficam fora da região que é substituída.

## Porque não há atualização em tempo real

A Democratia não tem consultas em segundo plano, websockets nem envio de eventos. É uma escolha, não
uma lacuna.

Atualizar em tempo real uma página que alguém está a ler desloca coisas sob o cursor, e atualizar em
tempo real um boletim que alguém está a preencher é ainda pior. A atualização explícita significa que a
página só muda quando você pede, e que sabe sempre se o que está a ver é atual — porque a página diz
quando foi desenhada.

## Versões

A Democratia não tem número de versão. As versões são identificadas pela data em que foram feitas, que
é como o [registo de alterações](/changelog) está organizado, e a data da versão atual aparece no
rodapé de todas as páginas.

Um número de versão seria uma segunda resposta à pergunta «que versão é esta?» — e a mais propensa a
ficar desatualizada, já que não significa nada sem uma tabela que o associe a uma data. A data é o
facto útil por si só: pode compará-la com a última vez que usou a aplicação.
