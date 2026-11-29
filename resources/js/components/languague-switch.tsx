import { Switch } from "@/components/ui/switch";
import { Lang, useLangStore } from "@/store/lang-store";
interface LanguagueSwitchProps {
    lang: string
    onLang: (v : Lang) => void
}

export function LanguagueSwitch({ lang ,onLang } : LanguagueSwitchProps) {
  // Bloqueado durante el cambio de idioma y su cooldown, para evitar recargas en ráfaga
  const locked = useLangStore((l) => l.locked)

  return (
        <Switch name="default" style={{ color: "#ffffff"}} onValueChange={(v) => onLang(v as Lang)}  >
          <Switch.Control  value="es" label="ES" defaultChecked={lang === "es"} disabled={locked} />
          <Switch.Control  value="en" label="EN" defaultChecked={lang === "en"} disabled={locked} />
        </Switch>
  );
}

export default LanguagueSwitch
