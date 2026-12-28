import { Head } from "@inertiajs/react"
import WorkShowLayout from "@/layouts/app/work-show-layout"
import { useLangStore } from "@/store/lang-store"
import { DATA_WORK_SHOW } from "@/constants/work-show-constants"
import { REPORT_FORM_CONSTANTS } from "@/constants/report-form-constants"
import { ReportClaimNote, ReportStateNotice } from "@/core/desktop/forms/report-form-components"
import ReportForm from "@/core/forms/report-form"
import useReportCreate from "@/hooks/custom/forms/use-report-create"
import { WorkShowReportsProps } from "@/types/custom/work-show-types"

/**
 * works/show/reports: reportar el post por incumplir las normas de la comunidad (moderación).
 * Solo usuarios verificados y nunca el propio autor; `reportForm.state` dice qué se pinta.
 * Que el contenido sea tuyo no se reporta: se reclama (enlace a forms/claim al final).
 */
function WorkShowReports({ work, post, reportForm }: WorkShowReportsProps) {

  const lang = useLangStore((l) => l.lang)

  const DATA = REPORT_FORM_CONSTANTS[lang]

  const { formRef, processing, handleCreate } = useReportCreate(work.slug, post.id)

  return (
    <>
      <Head title={DATA_WORK_SHOW[lang].heads.reports} />
      <section className="flex flex-col gap-4 text-mizume-secondary-foreground" aria-labelledby="report-title">
        <header className="flex flex-col gap-1">
          <h2 id="report-title" className="text-title-section font-bold">{DATA.title}</h2>
          <p className="text-sm opacity-80">{DATA.intro}</p>
        </header>

        {reportForm.state === "open"
          ? <ReportForm ref={formRef} DATA={DATA} lang={lang} media={reportForm.media} limits={reportForm.limits} onSubmit={handleCreate} processing={processing} />
          : <ReportStateNotice DATA={DATA} state={reportForm.state} />}

        {reportForm.state !== "own" && <ReportClaimNote DATA={DATA} postId={post.id} />}
      </section>
    </>
  )
}

WorkShowReports.layout = WorkShowLayout

export default WorkShowReports
