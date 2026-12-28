/**
 * forms/request-role: pedir ser editor. Aquí llega también quien intenta entrar al taller sin permiso.
 * El formulario solo sale si puede pedirlo (state = open); si no, se explica por qué y qué puede hacer.
 */

import { Head, Link, useForm } from "@inertiajs/react"
import { FormEvent } from "react"
import { BlocTurtleMessage } from "@/blocs/bloc-turtle"
import EditorLeftNotice from "@/components/editor-left-notice"
import HelpForms from "@/components/help-forms"
import RequiredMark from "@/components/required-mark"
import InputError from "@/components/input-error"
import { BREADCRUMBS } from "@/constants/breadcrumb-constants"
import { EDITOR_REQUEST_DATA } from "@/constants/editor-request-constants"
import { BlogLayout } from "@/layouts/app"
import { useLangStore } from "@/store/lang-store"
import { Route } from "@/types"
import { RequestRoleProps } from "@/types/custom/editor-request-types"

const BTN = "inline-flex items-center justify-center rounded-md bg-mizume-tertiary px-6 py-2 font-bold text-mizume-tertiary-foreground cursor-pointer transition-colors hover-tint focus-visible:outline-none focus-visible:ring-2 focus-visible:ring-input-focus disabled:cursor-wait disabled:opacity-60"

function RequestRole({ state, sent_at, retry_at, reply, editorLeft, limits }: RequestRoleProps) {

  const lang = useLangStore((l) => l.lang)

  const DATA = EDITOR_REQUEST_DATA[lang]

  const { data, setData, post, processing, errors } = useForm({ message: "" })

  const routes: Route[] = [
    { label: BREADCRUMBS[lang].request_role, url: route("forms.request") },
  ]

  const onSubmit = (e: FormEvent) => {
    e.preventDefault()
    post(route("forms.request.store"), { preserveScroll: true })
  }

  const date = (day: string) => new Date(`${day}T00:00:00`).toLocaleDateString(lang, { dateStyle: "long" })

  const links = {
    guest: [{ label: DATA.links.guest, url: route("register") }, { label: DATA.links.login, url: route("login") }],
    editor: [{ label: DATA.links.editor, url: route("panel.workshop") }],
    unverified: [{ label: DATA.links.unverified, url: route("verification.notice") }],
    strikes: [{ label: DATA.links.strikes, url: route("strikes.index") }],
    pending: [],
    waiting: [],
    open: [],
  }[state]

  return (
    <BlogLayout routes={routes}>
      <Head title={BREADCRUMBS[lang].request_role} />

      <div className="mx-auto flex w-full max-w-3xl flex-col gap-6 rounded-lg border border-border/50 bg-secondary p-4 text-secondary-foreground shadow-lg sm:p-8">
        <div className="flex flex-col gap-3">
          <h1 className="form_title">{DATA.form.title}</h1>
          <p className="text-sm">{DATA.form.intro}</p>
        </div>

        <EditorLeftNotice left={editorLeft} lang={lang} />

        {state === "open" ? (
          <form onSubmit={onSubmit} noValidate className="flex flex-col gap-3">
            <label htmlFor="message" className="font-bold">{DATA.form.message} <RequiredMark /></label>
            <textarea
              id="message"
              value={data.message}
              onChange={(e) => setData("message", e.target.value)}
              maxLength={limits.max}
              rows={7}
              required
              placeholder={DATA.form.placeholder}
              aria-invalid={Boolean(errors.message)}
              className="min-h-40 max-h-128 w-full rounded-md bg-input p-3 text-input-foreground placeholder:text-input-placeholder outline-none focus-visible:ring-2 focus-visible:ring-input-focus"
            />
            <div className="flex justify-between gap-2">
              <InputError message={errors.message} />
              <span className="ml-auto text-xs">{data.message.length}/{limits.max}</span>
            </div>

            <div className="rounded-xl bg-mizume-primary p-4 text-mizume-primary-foreground">
              <HelpForms className="" lang={lang} helpText={DATA.form.help} notes={DATA.form.notes(limits.min, limits.max)} policies={["editor-request", "create-post", "create-work"]} links={false} />
            </div>

            <button type="submit" disabled={processing} aria-busy={processing} className={`${BTN} self-end`}>
              {processing ? DATA.form.processing : DATA.form.submit}
            </button>
          </form>
        ) : (
          <div className="flex flex-col items-center gap-4 text-center">
            <BlocTurtleMessage status="smile" text={DATA.states[state]} />

            {state === "pending" && sent_at && <p className="text-sm">{DATA.sentAt} {date(sent_at)}</p>}
            {state === "waiting" && reply && <p className="whitespace-pre-line break-words"><strong>{DATA.reply}:</strong> {reply}</p>}
            {state === "waiting" && retry_at && <p className="text-sm">{DATA.retryAt} {date(retry_at)}</p>}

            {links.length > 0 && (
              <div className="flex flex-wrap justify-center gap-3">
                {links.map((link) => <Link key={link.url} href={link.url} className={BTN}>{link.label}</Link>)}
              </div>
            )}
          </div>
        )}
      </div>
    </BlogLayout>
  )
}

export default RequestRole
