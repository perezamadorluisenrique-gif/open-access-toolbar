# Readwell Bar Pro: plan (solo diseño, nada construido)

Este documento explica qué sería **Readwell Bar Pro**, por qué tendría sentido, qué haría y cómo se conectaría con el plugin gratis. No hay código de Pro en este repositorio, ni código de licencias, ni cobros. Es un plan para decidir.

## 1. Por qué

- Quien paga por accesibilidad paga para **reducir riesgo legal**: la Ley Europea de Accesibilidad (EAA) se aplica desde junio de 2025, y en Estados Unidos siguen las demandas por la ADA.
- El líder de pago en WordPress, **Equalize Digital Accessibility Checker**, tiene más de 10.000 instalaciones y cobra **190, 750 y 2.250 dólares al año**. Su plan gratis solo revisa entradas y páginas.
- **accessiBe cerró su plugin de WordPress el 27 de noviembre de 2026.** Hay clientes buscando alternativa.
- Las barras de accesibilidad ("overlays") tienen mala fama: atraen demandas y la FTC multó a un proveedor por prometer cumplimiento. Por eso Readwell Bar se presenta como **"revisor + arreglos reales"**, y la barra es un extra opcional.
- Regla de oro, en la gratis y en Pro: **nunca prometer que el sitio "cumple" una ley.** Decimos lo que hace el plugin y nada más.

## 2. Qué tiene ya la versión gratis (y seguirá teniendo)

WordPress.org no permite quitar ni bloquear funciones de la versión gratis para venderlas en Pro. Todo esto queda gratis para siempre:

- **Revisión de contenido** de cada entrada, página y tipo de contenido público (también productos de WooCommerce, pero solo su texto), una por una, cuando el dueño pulsa el botón.
- **Revisión de una página completa** que el dueño elige (con tema y plugins incluidos), una cada vez.
- Cada problema con **gravedad** (crítico, serio, moderado), **por qué importa**, **cómo arreglarlo** y su **regla WCAG 2.2** con enlace a la explicación del W3C.
- **Arreglos que se encienden** uno a uno: enlace "saltar al contenido", contorno de foco visible, idioma de la página, permitir zoom, nombres para campos sin etiqueta y para iconos-enlace/botones (solo cuando se sabe con seguridad).
- **Generador de declaración de accesibilidad** (plantilla, no asesoría legal).
- **Barra para visitantes**, opcional y apagada en instalaciones nuevas.

La línea entre gratis y Pro es sencilla: **la gratis revisa una cosa cada vez, cuando tú lo pides. Pro revisa todo el sitio solo, guarda el historial y hace informes.**

## 3. Qué añadiría Readwell Bar Pro

Pro sería **un plugin aparte** ("Readwell Bar Pro") que se descarga desde la web de Enrique, no desde wordpress.org. Necesita tener instalada la versión gratis y se engancha a ella (ver sección 5).

1. **Revisión de todo el sitio, y programada**
   - Revisa todas las páginas completas, no solo el texto: portada, entradas, páginas, tipos de contenido propios, archivos (categorías, etiquetas, autores) y búsquedas.
   - **WooCommerce**: fichas de producto completas, tienda, carrito y página de pago (con un carrito de prueba).
   - Se programa (cada día o cada semana) y avisa por email al dueño si aparecen problemas nuevos.
   - Funciona por tandas pequeñas, igual que la gratis, para no tumbar hostings baratos.

2. **Historial**
   - Guarda cada revisión: cuántos problemas había, cuáles se arreglaron, cuáles son nuevos.
   - Gráfica sencilla de evolución. Sirve para demostrar "esfuerzo continuado", que es lo que piden la EAA y los abogados en EE. UU.

3. **Informes para clientes (PDF y CSV)**
   - Informe en PDF con el logo de la agencia (marca blanca): resumen, problemas por gravedad, qué se arregló y cuándo.
   - Exportación CSV para hojas de cálculo o herramientas de tickets.
   - Texto del informe siempre honesto: "problemas encontrados por revisión automática", nunca "sitio conforme".

4. **Panel para agencias y multisite**
   - En WordPress multisite: un panel en la red con el estado de todos los sitios.
   - Para agencias con sitios separados: en una primera versión, exportar/importar resultados; un panel central en la nube sería una fase posterior (y tendría que declararse como servicio externo).

5. **Sugerencias de texto alternativo (imágenes y PDF)**
   - **Imágenes**: propone un texto alternativo a partir de lo que ya hay (pie de foto, título, nombre del archivo limpio, texto cercano). El dueño revisa y acepta; nunca se aplica solo.
   - Opción futura con IA: solo si el dueño la activa, avisando de que la imagen se envía a un servicio externo.
   - **PDF**: revisa si los PDF subidos tienen etiquetas, título e idioma, y lista los que no, con cómo arreglarlo.

## 4. Precios sugeridos

| Plan | Sitios | Precio |
|---|---|---|
| Personal | 1 sitio | **99 $/año** |
| Profesional | 5 sitios | **349 $/año** |
| Agencia | 25 sitios | **899 $/año** |

Comparación: Equalize Digital cobra 190, 750 y 2.250 $/año por planes parecidos. Pro sale aproximadamente a la mitad o menos, con una gratis más completa.

Cómo cobrar y dar licencias (Freemius, Lemon Squeezy, Paddle u otro) se decide aparte. Ese código vive solo en Pro, nunca en la gratis.

## 5. Cómo se conecta Pro con la gratis (los "ganchos")

La gratis ya tiene "ganchos" (en WordPress se llaman *actions* y *filters*): puntos donde otro plugin puede añadir cosas sin tocar el código de la gratis. WordPress.org los permite porque sirven a cualquier desarrollador, no solo a Pro. La gratis **no muestra nada de Pro**: ni anuncios, ni botones bloqueados.

| Gancho | Tipo | Qué permite | Para qué lo usaría Pro |
|---|---|---|---|
| `oatb_issue_types` | filter | Añadir tipos de problema nuevos (nombre, por qué, cómo arreglar, gravedad, regla WCAG) | Problemas de PDF, de WooCommerce, etc. |
| `oatb_post_issues` | filter | Añadir o quitar problemas encontrados en una entrada | Revisiones extra (PDF enlazados, alt sugerido) |
| `oatb_check_finished` | action | Avisa cuando termina una revisión de contenido, con los resultados | Guardar el historial |
| `oatb_page_check` | filter | Recibe el resultado de la revisión de una página completa | Guardar historial de páginas y usarlo en informes |
| `oatb_check_screen_after` | action | Pintar paneles extra al final de Herramientas > Accessibility Check | Historial, informes, programación |
| `oatb_check_post_types` | filter | Elegir qué tipos de contenido se revisan | Ajustes finos por sitio |
| `oatb_apply_fixes` | filter | Apagar los arreglos en ciertas páginas | Excepciones por URL |
| `oatb_fixed_page_html` | filter | Recibe el HTML de la página después de los arreglos | Arreglos extra de Pro |
| `oatb_fix_keywords` | filter | Añadir palabras que dan nombre a iconos (por ejemplo "carrito") | Diccionarios por idioma o tema |
| `oatb_vague_link_texts` | filter | Añadir textos de enlace poco claros ("pincha aquí") | Listas por idioma |
| `oatb_statement_sections` | filter | Cambiar las secciones de la declaración de accesibilidad | Plantillas por país |
| `oatb_show_toolbar` | filter | Ocultar la barra en ciertas páginas | Excepciones por URL |

Además, Pro puede llamar directamente a funciones de la gratis que ya existen y están probadas: `OATB_Checker::check()` (revisa un trozo de HTML), `OATB_Scanner::analyze_page()` (revisa una página entera) y `OATB_Fixes::apply()` (aplica los arreglos).

## 6. Lo que NO haremos

- No bloquear, esconder ni "gris-ar" nada en la gratis.
- No poner avisos ni anuncios de Pro en la gratis hasta que Enrique lo decida (y si se hace, discreto y sin molestar).
- No meter código de licencias, pruebas gratis con fecha ni llamadas a servidores en la gratis.
- No prometer "cumplimiento" ni "protección contra demandas" en ningún texto, ni en la web de venta.

## 7. Orden de trabajo propuesto

1. Publicar esta versión gratis mejorada y recoger opiniones (1–2 meses).
2. Pro v1: revisión de todo el sitio + programada + historial + CSV (lo más pedido y lo más fácil de explicar).
3. Pro v1.1: informes PDF con marca blanca.
4. Pro v1.2: multisite y sugerencias de texto alternativo.
5. Más adelante: panel central para agencias (servicio en la nube) e IA opcional.

## 8. Preguntas para Enrique

- ¿Con qué plataforma cobrar (Freemius, Lemon Squeezy, Paddle)?
- ¿Con qué nombre y dominio se vende Pro?
- ¿Se menciona Pro en la ficha de wordpress.org (permitido si es solo una mención) o se espera?
- ¿Precios en dólares solamente, o también en euros para clientes europeos?
