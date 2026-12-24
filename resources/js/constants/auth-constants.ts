/**
 * @fileoverview Textos de las vistas de autenticación (pages/auth)
 */

import { Lang } from "@/store/lang-store";

/** Ejemplos de los campos: no se traducen */
export const AUTH_PLACEHOLDERS = {
    email: "email@example.com",
}

const es = {
    /** Campos compartidos por todos los formularios */
    fields: {
        name: "Nombre",
        name_placeholder: "Nombre completo",
        email: "Correo electrónico",
        password: "Contraseña",
        password_confirmation: "Confirmar contraseña",
        birth_date: "Fecha de nacimiento",
        birth_date_hint: "La usamos para comprobar la edad mínima y adaptar el contenido.",
    },
    login: {
        title: "Iniciar sesión",
        description: "Inicia sesión en tu cuenta",
        forgot: "¿Olvidaste tu contraseña?",
        remember: "Recordarme",
        submit: "Iniciar sesión",
        google: "Continuar con Google",
        no_account: "¿No tienes cuenta?",
        register: "¡Regístrate!",
    },
    register: {
        breadcrumb: "Registro",
        title: "Crear una cuenta",
        description: "Introduce tus datos para crear tu cuenta",
        submit: "Crear cuenta",
        has_account: "¿Ya tienes cuenta?",
        login: "Inicia sesión",
    },
    birth_date: {
        title: "Tu fecha de nacimiento",
        description: "Nos falta este dato para completar tu cuenta",
        submit: "Continuar",
        skip: "Más tarde",
    },
    forgot: {
        title: "Recuperar contraseña",
        description: "Escribe tu correo y te enviaremos un enlace para restablecer tu contraseña",
        submit: "Enviar enlace",
        return_to: "O vuelve a",
        login: "iniciar sesión",
    },
    reset: {
        title: "Restablecer contraseña",
        description: "Escribe tu nueva contraseña",
        submit: "Restablecer contraseña",
    },
    confirm: {
        title: "Confirma tu contraseña",
        description: "Esta es una zona segura. Confirma tu contraseña antes de continuar.",
        submit: "Confirmar contraseña",
    },
    verify: {
        title: "Verificar correo",
        heading: "Verifica tu correo electrónico",
        text: "Te hemos enviado un enlace de verificación. Revisa tu bandeja de entrada y haz clic en el enlace.",
        sent: "¡Hemos enviado un nuevo enlace al correo con el que te registraste!",
        submit: "Reenviar correo de verificación",
        logout: "Cerrar sesión",
    },
    banned: {
        title: "Cuenta bloqueada",
        heading: "Tu cuenta está bloqueada",
        temporary: (date: string) => `El bloqueo es temporal y termina el ${date}.`,
        permanent: "El bloqueo es permanente.",
        automatic: "Es un bloqueo automático por acumular faltas.",
        manual: "Lo ha decidido un administrador.",
        reason: "Motivo",
        appeal: "Si crees que es un error, una persona lo revisará: escribe a",
        home: "Ir al inicio",
        homeNote: "Puedes seguir leyendo el blog sin cuenta.",
    },
}

// Tipado contra `es`: si falta o sobra una clave en `en`, falla al compilar
const en: typeof es = {
    fields: {
        name: "Name",
        name_placeholder: "Full name",
        email: "Email address",
        password: "Password",
        password_confirmation: "Confirm password",
        birth_date: "Date of birth",
        birth_date_hint: "We use it to check the minimum age and adapt the content.",
    },
    login: {
        title: "Log in",
        description: "Log in to your account",
        forgot: "Forgot your password?",
        remember: "Remember me",
        submit: "Log in",
        google: "Continue with Google",
        no_account: "Don't have an account?",
        register: "Sign up!",
    },
    register: {
        breadcrumb: "Sign up",
        title: "Create an account",
        description: "Enter your details to create your account",
        submit: "Create account",
        has_account: "Already have an account?",
        login: "Log in",
    },
    birth_date: {
        title: "Your date of birth",
        description: "We need this to complete your account",
        submit: "Continue",
        skip: "Later",
    },
    forgot: {
        title: "Forgot password",
        description: "Enter your email and we will send you a link to reset your password",
        submit: "Send reset link",
        return_to: "Or return to",
        login: "log in",
    },
    reset: {
        title: "Reset password",
        description: "Enter your new password",
        submit: "Reset password",
    },
    confirm: {
        title: "Confirm your password",
        description: "This is a secure area. Please confirm your password before continuing.",
        submit: "Confirm password",
    },
    verify: {
        title: "Verify email",
        heading: "Verify your email address",
        text: "We have sent you a verification link. Check your inbox and click the link.",
        sent: "We have sent a new link to the email address you signed up with!",
        submit: "Resend verification email",
        logout: "Log out",
    },
    banned: {
        title: "Account blocked",
        heading: "Your account is blocked",
        temporary: (date: string) => `The block is temporary and ends on ${date}.`,
        permanent: "The block is permanent.",
        automatic: "It is an automatic block for accumulating strikes.",
        manual: "An administrator decided it.",
        reason: "Reason",
        appeal: "If you think this is a mistake, a person will review it: write to",
        home: "Go to home",
        homeNote: "You can still read the blog without an account.",
    },
}

export const AUTH_CONSTANTS: Record<Lang, typeof es> = { es, en }
