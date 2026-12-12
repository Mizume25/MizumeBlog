import { COMMENTS_DATA } from '@/constants/comments-constants'
import { useLangStore } from '@/store/lang-store'

function ReplyBTN({ openAnswer } : { openAnswer: () => void }) {
    const lang = useLangStore((l) => l.lang);
    const DATA = COMMENTS_DATA[lang];

    const handleButton = () => openAnswer();
    
    return (
        <button
            onClick={handleButton}
            className="text-btn-info hover:text-btn-info/80 text-xs font-semibold transition-colors cursor-pointer"
        >
            {DATA.actions.reply}
        </button>
    )
}

export default ReplyBTN