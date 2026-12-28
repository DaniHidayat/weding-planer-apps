export type BannerSlide = {
    id: string;
    title: string;
    advertiser_name: string | null;
    description: string;
    image_url: string | null;
    target_url: string | null;
    is_ad: boolean;
};

export type BannerFormData = {
    title: string;
    advertiser_name: string;
    description: string;
    image: File | null;
    target_url: string;
    sort_order: number;
    starts_at: string;
    ends_at: string;
    target_city_id: string;
    is_active: boolean;
    is_ad: boolean;
};

export function emptyBannerForm(): BannerFormData {
    return {
        title: '',
        advertiser_name: '',
        description: '',
        image: null,
        target_url: '',
        sort_order: 1,
        starts_at: '',
        ends_at: '',
        target_city_id: '',
        is_active: true,
        is_ad: false,
    };
}
