<?php

declare(strict_types=1);

/*
| Vocabulário partilhado da interface
|--------------------------------------------------------------------------
| Texto que não pertence a nenhuma funcionalidade em particular: a barra de
| ferramentas das listagens, o painel de filtros, a ordenação, a alternância de
| apresentação e os poucos verbos que todos os ecrãs usam.
*/

return [

    'actions' => [
        'apply' => 'Aplicar',
        'clear_filters' => 'Limpar filtros',
        'show' => 'Mostrar',
        'hide' => 'Ocultar',
        'more' => 'Mais',
        'close' => 'Fechar',
        'search' => 'Pesquisar',
    ],

    'view' => [
        'label' => 'Apresentação',
        'card' => 'Cartões',
        'list' => 'Lista',
    ],

    'sort' => [
        'label' => 'Ordenar por',
        'current' => 'Ordenar por: :sort',
        'recent' => 'Atualizadas recentemente',
        'newest' => 'Mais recentes primeiro',
        'oldest' => 'Mais antigas primeiro',
        'deadline' => 'Prazo mais próximo',
        'deadline_last' => 'Prazo mais distante',
        'title' => 'Título A–Z',
        'title_desc' => 'Título Z–A',
        'status' => 'Fase',
    ],

    'filters' => [
        'heading' => 'Filtros',
        'applied' => ':count filtro aplicado|:count filtros aplicados',
        'active' => 'Filtrado por',
        'any' => 'Qualquer',
        'search' => 'Pesquisar',
        'status' => 'Fase',
        'visibility' => 'Visibilidade',
        'method' => 'Método de votação',
        'role' => 'O seu papel',
        'participation' => 'A sua participação',
        'archive' => 'Arquivo',
        'remove' => 'Remover o filtro :filter',
    ],

    'results' => [
        'count' => ':count resultado|:count resultados',
    ],

];
