/**
 *  @fileoverview Archivos de componentes de post index 
 */

interface PostIndexMainProps {
    children: React.ReactNode
}

export const PostIndexMain = ({ children }: PostIndexMainProps) => {
    return (
        <div className="mx-auto grid w-full max-w-page grid-cols-1 gap-8 rounded-2xl bg-mizume-primary p-panel md:grid-cols-1 xl:grid-cols-2">
            {children}
        </div>
    )
}