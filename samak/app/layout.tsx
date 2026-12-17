import type { Metadata } from "next";
import "./globals.css";

export const metadata: Metadata = {
  title: "SAMAK — Les belles trouvailles commencent ici",
  description: "Découvrez SAMAK, la marketplace des objets qui ont quelque chose en plus. Achetez, vendez, enchérissez et trouvez votre prochain coup de cœur.",
  icons: {
    icon: "/favicon.svg",
    shortcut: "/favicon.svg",
  },
};

export default function RootLayout({
  children,
}: Readonly<{
  children: React.ReactNode;
}>) {
  return (
    <html lang="fr">
      <body className="antialiased">{children}</body>
    </html>
  );
}
