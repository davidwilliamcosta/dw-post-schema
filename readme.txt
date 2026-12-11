=== DW Post Schema ===
Contributors: davidwilliamcosta
Requires at least: 6.0
Tested up to: 6.9
Requires PHP: 7.4
Stable tag: 1.0.0
License: GPLv2 or later

Dados estruturados (BlogPosting e FAQPage) nos posts, integrados ao Rank Math free.

== Descrição ==

Adiciona ao editor de posts a caixa "Dados estruturados (Schema)", com:

* BlogPosting gerado a partir do post (título, meta description, imagem destacada, datas, categoria e tags).
* Autor do schema como Organização (loja ou empresa) ou Pessoa (autor do post).
* Perguntas frequentes (FAQPage) cadastradas direto no post, só no JSON-LD.
* Importação de FAQ colando um JSON-LD pronto (com ou sem a tag script).
* Schema adicional em JSON-LD livre (HowTo, Recipe, Event etc.), restrito a administradores.
* Shortcode [dwps_faq titulo="Perguntas frequentes"] para exibir o FAQ no texto do post.

= Como convive com plugins de SEO =

* Rank Math ativo: o BlogPosting continua sendo do Rank Math. O plugin entra no mesmo @graph pelo filtro rank_math/json_ld, troca o autor para a Organização quando escolhido, acrescenta o FAQPage (junta com o bloco de FAQ do Rank Math sem repetir perguntas) e os schemas adicionais. Nada sai duplicado e o limite de um schema da versão free não interfere.
* Yoast ativo: o artigo fica com o Yoast; o plugin publica só FAQPage e schemas adicionais.
* Nenhum dos dois: o plugin publica Organization, BlogPosting, FAQPage e extras em um único bloco JSON-LD.

= Filtros =

* dwps_blogposting ( $node, $post, $meta )
* dwps_faqpage ( $node, $post, $faq )
* dwps_organization ( $node )
* dwps_graph ( $graph, $post, $meta ), só na publicação própria

== Configurações ==

Configurações > Schema dos posts: nome e logo da organização, tipos de conteúdo atendidos e autor padrão.

== Changelog ==

= 1.0.0 =
* Primeira versão.
