# MizumeBlog
## Historia
### Inicios
MizumeBlog es un proyecto web personal que se inició en octubre del año 2024. Siempre he querido desarrollar un blog personal completamente personalizado, al no gustarme ningún contenido comunitario en relación con el anime y el manga, que es principalmente donde giran mis principales intereses, junto a los literarios.

El blog comenzó siendo una beta de **HTML/CSS/JS/PHP** completamente estática. A mediados de marzo/abril fue cuando implementé definitivamente un stack tecnológico que en principio no dominaba demasiado bien, pero a base de prueba y error me fui acostumbrando a su ecosistema.

* Laravel - Backend
* React - Frontend
* TS/PHP - Lenguaje ES/EC

### Problemas
Como se puede apreciar en [GitHub](https://github.com/Mizume25/MizumeBlog), la primera versión fue lanzada el 08/07/2026, pero antes de esa primera versión hubo otra que nunca llegué a tagear, una versión que fue un desastre: código duplicado, archivos enormes, rutas duplicadas, lógica del backend desorganizada y vulnerable y, sobre todo, contenido estático que seguía ahí.

Es más, era tan malo que ni siquiera usaba modelos de Laravel. No me di cuenta de su utilidad hasta que empecé las prácticas de empresa, donde la formación informática fue tal que, al regresar, tenía unas ganas enormes de cambiar de proyecto, pero partí de lo que tenía.

La versión siguiente, la 1.2.0, implementa una mejora significativa en cuanto a modularización de código se refiere, pero es un completo desastre a nivel de escalabilidad y sigue pecando de código vulnerable y, nuevamente, de contenido estático que nunca termina de asentarse correctamente.

En el lapso de agosto, durante mis vacaciones, saqué su última versión el 5 de septiembre, la 1.3.0, cuya mejora, si bien notoria, con todo el caos ya implementado, era cuestión de tiempo que me costara mantenerlo.

### Sobre Versiones finales
Entonces, después de toda la formación recibida y de las lecciones aprendidas a las malas, decidí reestructurar por vez definitiva la página web, implementando librerías como criterio principal, ya que anteriormente no usé ninguna; me di cuenta de su utilidad en las pruebas técnicas. Rediseñé toda la base de datos, desacoplé toda la lógica implementada y partí de cero.

Sin embargo, no empezaba como un vacío; todo lo contrario: tenía módulos construidos, componentes utilizables y, sobre todo, una entidad ya erigida. Era solo cuestión de coger todo eso y dinamizarlo de tal forma que tomara una estructura más profesional.

## ¿Qué es MizumeBlog?
Lo que comenzó como un proyecto personal donde publicar única y exclusivamente mis análisis pasó a querer compartirse con toda aquella persona que busque publicar sus observaciones sobre la obra que sea. Este cambio es para dotar a MizumeBlog de una entidad más allá de mi pasatiempo personal, marcarle un objetivo y darle un propósito.

No creo que MizumeBlog compita o llegue a competir en algún momento con las grandes aplicaciones de la industria del anime y el manga, ya asentadas en el mercado, y probablemente este proyecto sea más un portafolio mío que un proyecto real. Aun así, considero que vale la pena intentarlo: ofrecer una página accesible, bonita y estética que pueda animar a alguien a subir sus notas es más que suficiente para mí.

La única diferencia es que, para la difusión de contenido, MizumeBlog quiere proporcionar todas las vías de acceso posibles para dar créditos a cualquier uso y difusión de contenido de autores que muchas veces no los tienen. Se proporcionará una línea de reportes y reclamaciones, junto a una política estricta que involucre unas buenas prácticas comunitarias. No queremos que ninguna imagen de ningún artista circule por nuestra web sin dar la mencion correspondientes.

## Actualizaciones
Aqui se documentara todas las mejores de la app.

### [Unreleased]

### Change - 2026-08-20 
#### Arreglado
Interfaz para dispositivos tablets arreglada, interfaz de usuario mejorada.


### [1.2.0] - 2026-07-16
#### Añadido
- Interfaz de Usuario Mejorada
    1. Layout general de la página (TopBar + Footer)
    2. Accesibilidad a las secciones de la página 
    3. Optimización de renderizado de contenido 
    4. Descarga en PDF el contenido del post
#### Cambiado
- El onboarding ahora tiene 3 pasos en vez de 5

#### Arreglado
- El carrito se perdía al recargar la página

### [1.1.0] - 2026-07-08
Proyecto lleno de falencías internas, e interfaz de usuario poco accesible. 