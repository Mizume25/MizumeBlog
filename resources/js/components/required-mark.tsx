import { useLangStore } from '@/store/lang-store';

const NOTES = {
    es: { required: '(obligatorio)', one_language: '(obligatorio al menos en un idioma)', one_of: '(obligatorio rellenar al menos uno)' },
    en: { required: '(required)', one_language: '(required in at least one language)', one_of: '(at least one is required)' },
};

export type RequiredNote = keyof typeof NOTES.es;

interface RequiredMarkProps {
    /** Lo que oye un lector de pantalla. Sin él, el campo ya lleva required o aria-required */
    note?: RequiredNote;
}

export default function RequiredMark({ note }: RequiredMarkProps) {
    const lang = useLangStore((l) => l.lang);

    return (
        <>
            <span aria-hidden="true" className="required-mark">*</span>
            {note && <span className="sr-only">{NOTES[lang][note]}</span>}
        </>
    );
}
