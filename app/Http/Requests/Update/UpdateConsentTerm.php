<?php

namespace App\Http\Requests\Update;

use App\Http\Requests\Store\StoreConsentTerm;

/**
 * Editar un término: mismas reglas que crear (el formulario envía siempre todos los campos).
 * Ojo: editar un término de entity_contribution cambia su updated_at y vuelve a pedirlo a todos.
 */
class UpdateConsentTerm extends StoreConsentTerm
{
}
