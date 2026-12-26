import { Outfit, Inter } from "next/font/google";
import "./globals.css";
import "./site.css";

const outfit = Outfit({
  subsets: ["latin"],
  weight: ["400", "500", "600", "700", "800"],
  variable: "--font-outfit",
  display: "swap",
});

const inter = Inter({
  subsets: ["latin"],
  weight: ["400", "500", "600"],
  variable: "--font-inter",
  display: "swap",
});

// Başlıq və təsvirləri hər səhifəyə panel yazır (public/panel/publish.php).
export const metadata = {
  icons: {
    icon: "/assets/images/logo_v3.png",
  },
};

export default function RootLayout({ children }) {
  return (
    <html
      lang="az"
      suppressHydrationWarning
      className={`${outfit.variable} ${inter.variable} h-full antialiased`}
    >
      <body className="min-h-full flex flex-col">{children}</body>
    </html>
  );
}
