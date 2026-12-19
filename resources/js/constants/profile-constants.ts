

export const PROFILE_DATA = {
    es: {
        title: "Configuración",
        subtitle: "Gestiona tu perfil y la configuración de tu cuenta",
        sidebar: [
            {
                title: 'Perfil',
                url: '/settings/profile',

            },
            {
                title: 'Contraseña',
                url: '/settings/password',

            },
            {
                title: 'Historial',
                url: '/settings/history'
            },
            {
                title: 'Mis faltas',
                url: '/settings/strikes'
            },
            {
                title: 'Google Drive',
                url: '/settings/drive',
                editorOnly: true
            }
        ],
        profile: {
            title: "Información de Perfil",
            subtitle: "Actualiza tu correo electrónico aquí",
            labels: {
                name: "Nombre",
                email: "Correo electrónico",
                birth_date: "Fecha de nacimiento"
            },
            actions: {
                save: "Guardar Cambios",
                delete: "Eliminar Perfil"
            },
            delete: {
                title: "Borrar Perfil",
                subtitle: "Elimina tu cuenta y todos sus recursos",
                modal: {
                    title: "¿Seguro que quieres eliminar este perfil?",
                    message: "Una vez borrado, todas tus interacciones serán borradas"
                }
            }
        },
        password: {
            title: "Actualizar Contraseña",
            subtitle: "Asegúrate de que tu cuenta utilice una contraseña larga y aleatoria para mantener la seguridad.",
            labels: {
                current: "Contraseña Actual",
                new: "Nueva Contraseña",
                confirm: "Confirmar Contraseña"
            },
            actions: {
                save: "Guardar Cambios",
            },
        },
        history: {
            title: "Historial",
            delete: "Eliminar",
            prev: "Anterior",
            next: "Siguiente",
            featured: "Destacado",
            user: "Usuario",
            empty: "No hay comentarios",
            delete_post: "Borrar del post",
            delete_all: "Borrar todos",
            comments: { one: "comentario", many: "comentarios" },
            types: { article: "Artículo", legality: "Legal", community: "Comunidad", policies: "Política" },
            confirm: {
                one: { title: "¿Quieres eliminar este comentario?", text: "Esta acción lo borrará permanentemente." },
                post: { title: "¿Quieres eliminar todos los comentarios de este post?", text: "Esta acción borrará permanentemente tus comentarios." },
                all: { title: "¿Quieres eliminar todos tus comentarios?", text: "Esta acción borrará permanentemente todos tus comentarios en todos los posts." },
            },
        },
    },
    en: {
        title: "Settings",
        subtitle: "Manage your profile and account settings",
        sidebar: [
            {
                title: 'Profile',
                url: '/settings/profile',

            },
            {
                title: 'Password',
                url: '/settings/password',

            },
            {
                title: 'History',
                url: '/settings/history'
            },
            {
                title: 'My strikes',
                url: '/settings/strikes'
            },
            {
                title: 'Google Drive',
                url: '/settings/drive',
                editorOnly: true
            }
        ],
        profile: {
            title: "Profile Information",
            subtitle: "Update your email here",
            labels: {
                name: "Name",
                email: "Email",
                birth_date: "Date of birth"
            },
            actions: {
                save: "Save Changes",
                delete: "Delete Profile"
            },
            delete: {
                title: "Delete Account",
                subtitle: "Delete your account and all of its resources",
                modal: {
                    title: "Are you sure you want to delete this profile?",
                    message: "Once deleted, all your interactions will be erased."
                }
            }
        },
        password: {
            title: "Update Password",
            subtitle: "Ensure your account is using a long, random password to stay secure.",
            labels: {
                current: "Current Password",
                new: "New Password",
                confirm: "Confirm Password"
            },
            actions: {
                save: "Save Changes",
            },
        },
        history: {
            title: "History",
            delete: "Delete",
            prev: "Previous",
            next: "Next",
            featured: "Featured",
            user: "User",
            empty: "No comments",
            delete_post: "Delete from post",
            delete_all: "Delete all",
            comments: { one: "comment", many: "comments" },
            types: { article: "Article", legality: "Legal", community: "Community", policies: "Policy" },
            confirm: {
                one: { title: "Delete this comment?", text: "This will permanently delete it." },
                post: { title: "Delete all your comments on this post?", text: "This will permanently delete your comments." },
                all: { title: "Delete all your comments?", text: "This will permanently delete all your comments on every post." },
            },
        },
    }
}

export type PROFILE_DATA_TYPE = typeof PROFILE_DATA.es