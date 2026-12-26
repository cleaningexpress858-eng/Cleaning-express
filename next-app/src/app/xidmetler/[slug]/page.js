import ServicePage from '@/components/ServicePage';

// Yalnız şablon qurulur: hər xidmətin səhifəsini ondan panel yaradır (public/panel/publish.php).
export const dynamicParams = false;
export const generateStaticParams = () => [{ slug: 'sablon-slug' }];

export default async function Page({ params }) {
  return <ServicePage slug={(await params).slug} />;
}
