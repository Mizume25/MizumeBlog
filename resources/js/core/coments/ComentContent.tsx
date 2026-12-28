import { COMMENTS_DATA } from '@/constants/comments-constants'
import { useLangStore } from '@/store/lang-store'
import { CommentRecord , Reply } from '@/types/definitions';
import { SharedData } from '@/types';
import { usePage } from '@inertiajs/react';
import { useState } from 'react';

type OnDelete = (id: number) => Promise<void>
type OnCreate = (body: string, parent_id?: number | null) => Promise<void>
type OnUpdate = (id: number, body: string) => Promise<void>

/** Componentes compartidos  */
import {
    ComentProfile,
    ComentText
} from './index'
import EditComent from './EditComent';


/***
 * REPLAY DISPLAY
 * Contenido de Respuesta deplegado
 */
function ReplyContent({ answer, onDelete: deleteComment, onUpdate }: { answer: Reply, onDelete: OnDelete, onUpdate: OnUpdate }) {

    const { auth } = usePage<SharedData>().props;
    const lang = useLangStore((l) => l.lang);
    const DATA = COMMENTS_DATA[lang];

    /** Solo el autor puede editar (el backend también lo comprueba) */
    const isOwner = auth.user.id == answer.user.id;

    /** Borrar: el autor o un administrador (CommentPolicy) */
    const canDelete = isOwner || auth.user.role == 'admin';

    const [editing, setEditing] = useState(false);

    /** Borrar Respuesta */
    const onDelete = () => {
        deleteComment(answer.id);
    };

    return (
        <div className="ml-10 mt-4 flex gap-3 items-start border-l-2 border-item pl-4" >
            {/* Avatar Emoji */}
            <div className="text-xl pt-1">🐢</div>

            <div className="flex-grow bg-mizume-fourthary/40 p-3 rounded-r-lg" data-id={answer.id} >
                <div className="flex justify-between items-center mb-1">
                    <h5 className="font-bold text-card-header text-xs">{answer.user.name}</h5>
                    <span className="text-[10px] text-header-muted">{answer.publish_date}</span>
                </div>
                {editing ? (
                    <EditComent
                        initial={answer.description}
                        closeEdit={() => setEditing(false)}
                        onSave={(body) => onUpdate(answer.id, body)}
                    />
                ) : (
                    <p className="text-xs leading-relaxed text-md-muted">
                        {answer.description}
                    </p>
                )}

                {!editing && canDelete && (
                <div className="flex justify-start gap-3 mt-1">
                    {isOwner && (
                        <button
                            onClick={() => setEditing(true)}
                            className="text-[12px] font-medium text-card-header hover:text-header-foreground transition-colors duration-200 cursor-pointer uppercase tracking-tighter"
                        >
                            {DATA.actions.edit}
                        </button>
                    )}
                    <button
                        onClick={onDelete}
                        className="text-[12px] font-medium text-btn-danger/70 hover:text-btn-danger transition-colors duration-200 cursor-pointer uppercase tracking-tighter"
                    >
                        {DATA.actions.delete}
                    </button>
                </div>
                )}
            </div>
        </div>
    )
}



/**
 * Funcion para iterar y mapear todos los comentarios y respuestas
 * @param coments Comment
 * @returns 
 */
const content = (coments: CommentRecord[], onDelete: OnDelete, onCreate: OnCreate, onUpdate: OnUpdate) => {
        return (
            <>
                {coments.map((comment) => {

                    return (
                        <div key={comment.id} className="space-y-2">
                            <div className="flex gap-4 p-4 rounded-md bg-mizume-fourthary hover-tint [--tint:10%] transition-colors duration-300 border border-card-border/50">


                                <ComentProfile avatar={comment.user.avatar} />
                                
                                 {/*** Comentario de texto */}
                                <ComentText coment={comment} onDelete={onDelete} onCreate={onCreate} onUpdate={onUpdate} />


                            </div>

                            {/* Mapeo de Respuestas (Replies) */}
                            {comment.replies && comment.replies.length > 0 &&

                                (
                                    <div className="ml-12 space-y-2">
                                        {comment.replies.map((reply: Reply) => (
                                            <ReplyContent
                                                key={reply.id}
                                                answer={reply}
                                                onDelete={onDelete}
                                                onUpdate={onUpdate}
                                            />
                                        ))}
                                    </div>
                                )}
                        </div>
                    );
                })}
            </>
        );
    };



function ComentContent({ coments, onDelete, onCreate, onUpdate }: { coments: CommentRecord[], onDelete: OnDelete, onCreate: OnCreate, onUpdate: OnUpdate }) {




    return (
        <div className="space-y-6 mb-10" id='contentForm'>
            {content(coments, onDelete, onCreate, onUpdate)}
        </div>
    );
}

export default ComentContent;