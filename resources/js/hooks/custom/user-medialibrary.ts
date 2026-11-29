import { MediaFilter, MediaType } from "@/constants/media-constants";
import { useState } from "react";



export function useMediaLibrary(filters: MediaFilter) {


    const [type, setType] = useState<MediaType | null>(filters.type ?? null);
    const [search_artist, setSearchArtist] = useState(filters.search_artist ?? null);
    const [search_name, setSearchName] = useState(filters.search_name ?? null);
    const [work, setWork] = useState(filters.work ?? null);



    return {
        type,
        setType,
        search_artist,
        search_name,
        work,
        setSearchArtist,
        setSearchName,
        setWork    
    }
}