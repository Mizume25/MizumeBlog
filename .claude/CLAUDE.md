# MIZUMEBLOG
Proyecto web. 

Stack Tecnológico
- React 
- Laravel 13 
- Typescript 
- PHP => 8.3
- Tailwindcss 


Blog personal para compartir lecturas en comunidad con varias entidades que representant diferentes modalidades. Site multilenguaje es/en (con es como idioma por defecto),
el Blog se componente de 3 roles: 


| Usuario Comun | | Usuario Comun | Editor de Posts | Administrador |
| :--- | | :--- | :--- | :--- |
| Invitado | | User | Editor | Admin |


Todo la gestion de estas 4 entidades las tienes definidas en !`dictionary.yml` Permisos, roles y entidades


### Estructura 

````
MizumeBlog/
├── .claude/
├── .github/
├── app/
    ├── Console/
    ├── Enums/
    ├── Filters/ # Objetos PHP para el filtrado de entidades
    ├── Http/ 
        ├── Controllers/
        ├── Middleware/
        ├── Requests/
    ├── Models/
    ├── Observers/
    ├── Policies/
    ├── Providers/
    └── Services/
├── bootstrap/
├── config/
├── database/
├── docker/
├── docs/
├── lang/ # Archivos de idioma configurados en es/en
├── node_modules/
├── public/
├── resources/
├── routes/
├── storage/
├── tests/
├── vendor/
```




