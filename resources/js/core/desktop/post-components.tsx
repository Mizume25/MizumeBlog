/**
 * @fileoverview Componentes de post
 */

import { POST_DATA_TYPE } from "@/constants/post-constants";
import { Lang } from "@/store/lang-store";
import { PostProps } from "@/types/custom/post-types";

interface PostMainProps extends PostProps {
    lang: Lang,
    DATA: POST_DATA_TYPE,
}

export const PostMain = ({ DATA }: PostMainProps) => {

    return (
        <div className="bg-mizume-primary flex-1 flex flex-col w-full lg:p-8 rounded-2xl">
            <h1>{DATA.head}</h1>
        </div>
    )
}
