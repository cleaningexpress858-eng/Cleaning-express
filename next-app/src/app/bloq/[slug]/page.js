import ArticlePage from '@/components/ArticlePage';

// Yalnız şablon qurulur: hər məqalənin səhifəsini ondan panel yaradır (public/panel/publish.php).
export const dynamicParams = false;
export const generateStaticParams = () => [{ slug: 'sablon-slug' }];

export default async function Page({ params }) {
  return <ArticlePage slug={(await params).slug} />;
}
