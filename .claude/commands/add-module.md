---
name: add-module
description: Usar cuando el usuario pida crear o ampliar un módulo de la app, es decir, una utilidad nueva o el ciclo de vida de una funcionalidad (por ejemplo, el CRUD de Tags). No usar para corregir errores ni para cambios solo de estilo.
model: opus
---

# Add Module

Un "módulo" es una utilidad nueva o la ampliación de una funcionalidad de la app.

## 1. Validar la petición
Necesito dos datos: la funcionalidad concreta y el alcance (backend, frontend o ambos).
- Si falta el alcance, pregunta una sola vez.
- Si la respuesta sigue siendo ambigua, o no puedes preguntar, detente: no modifiques nada e indica qué falta.

## 2. Preparar contexto
Lee `CLAUDE.md` y un módulo existente como referencia de estructura y convenciones.

## 3. Ejecutar delegando en este orden
- Backend: agente `backend` (migración, modelo, controlador, rutas, tests).
- Frontend: `disenador` (spec en `docs/specs/`), después `maquetador`, después `revisor-accesibilidad`.
- Si el revisor devuelve REQUIERE CAMBIOS, vuelve al `maquetador`. Máximo 2 vueltas; si persiste, detente y reporta.

## 4. Verificar
Ejecuta `php artisan test`. No des el módulo por terminado si falla.

## 5. Documentar
Escribe `docs/features/<nombre-modulo>.md` con: alcance, archivos creados o modificados, decisiones tomadas y pendientes.