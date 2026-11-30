import React, { useEffect, useState } from "react";
import axios from "axios";
import MainLayout from "../layouts/MainLayout";
import HeroBanner from "../components/HeroBanner";
import BookSliderSection from "../components/BookSliderSection";
import LoginRequiredModal from "../components/LoginRequiredModal";
import ProductService from "../services/ProductService";

// ============================================================================
// CẤU HÌNH TRANG CHỦ (HOME PAGE CONFIG)
// ============================================================================
const HOME_API_ENDPOINT = "/api/home";
const MAX_SLIDER_BOOKS = 12; // Số sách tối đa trên mỗi slider (3 lượt trượt x 4 sách)
const SLIDER_AUTOPLAY_INTERVAL = 4200; // Thời gian tự động lướt slider (ms)
const SKELETON_COUNT = 4; // Số thẻ khung xương hiển thị khi đang tải dữ liệu
const TOAST_DURATION_MS = 3000; // Thời gian hiển thị thông báo giỏ hàng (ms)

const HOME_SECTIONS_CONFIG = {
  newest: {
    id: "section-newest",
    subtitle: "Vừa cập bến kệ sách",
    title: "Sách Mới Về",
    badgeText: "Mới phát hành",
    viewAllHref: "/products?sort=newest",
  },
  bestseller: {
    id: "section-bestseller",
    subtitle: "Độc giả tin chọn",
    title: "Sách Bán Chạy Nhất",
    badgeText: "🔥 Hot",
    viewAllHref: "/products?sort=bestseller",
  },
  topRated: {
    id: "section-top-rated",
    subtitle: "Cộng đồng bình chọn",
    title: "Top Sách Đánh Giá Cao",
    badgeText: "★ Đánh giá cao",
    viewAllHref: "/products?sort=rating",
  },
  category: {
    subtitle: "Tủ sách chuyên đề",
    viewAllBaseHref: "/products?category_id=",
  },
};

const HOME_MESSAGES = {
  loadError: "Không thể tải dữ liệu sách từ hệ thống.",
  addToCartError: "Không thể thêm vào giỏ hàng, vui lòng thử lại.",
  addToCartSuccess: (bookTitle) => `Đã thêm "${bookTitle}" vào giỏ hàng.`,
};
// ============================================================================

function normalizeHomeBook(book) {
  if (!book || typeof book !== "object") return book;

  const currentPrice = Number(book.price || 0);
  const discount = Math.min(Math.max(Number(book.discount || 0), 0), 100);
  const existingOriginal = Number(
    book.original_price ?? book.old_price ?? book.list_price ?? 0
  );

  if (existingOriginal > currentPrice) {
    return {
      ...book,
      original_price: existingOriginal,
      price: currentPrice,
    };
  }

  if (discount > 0 && discount < 100 && currentPrice > 0) {
    return {
      ...book,
      original_price: Math.round(currentPrice / (1 - discount / 100)),
      price: currentPrice,
    };
  }

  return book;
}

export default function Home() {
  const [latestBooks, setLatestBooks] = useState([]);
  const [bestsellerBooks, setBestsellerBooks] = useState([]);
  const [topRatedBooks, setTopRatedBooks] = useState([]);
  const [categoriesWithBooks, setCategoriesWithBooks] = useState([]);
  const [loading, setLoading] = useState(true);
  const [error, setError] = useState("");
  const [loginModalOpen, setLoginModalOpen] = useState(false);
  const [cartToast, setCartToast] = useState({ type: "", text: "" });

  useEffect(() => {
    axios
      .get(HOME_API_ENDPOINT)
      .then((res) => {
        const data = res.data?.data || {};
        const rawLatest = Array.isArray(data.latest_books)
          ? data.latest_books.map(normalizeHomeBook)
          : [];

        const rawCategories = Array.isArray(data.categories_with_books)
          ? data.categories_with_books.map((cat) => ({
              ...cat,
              books: Array.isArray(cat.books)
                ? cat.books.map(normalizeHomeBook)
                : [],
            }))
          : [];

        const allPool =
          rawLatest.length > 0
            ? rawLatest
            : rawCategories.flatMap((c) => c.books || []);

        const bestsellers =
          Array.isArray(data.bestseller_books) && data.bestseller_books.length > 0
            ? data.bestseller_books.map(normalizeHomeBook)
            : [...allPool].sort(
                (a, b) => Number(b.sold_count || 0) - Number(a.sold_count || 0)
              );

        const topRated =
          Array.isArray(data.top_rated_books) && data.top_rated_books.length > 0
            ? data.top_rated_books.map(normalizeHomeBook)
            : [...allPool].sort(
                (a, b) => Number(b.rating || 0) - Number(a.rating || 0)
              );

        setLatestBooks(rawLatest.slice(0, MAX_SLIDER_BOOKS));
        setBestsellerBooks(bestsellers.slice(0, MAX_SLIDER_BOOKS));
        setTopRatedBooks(topRated.slice(0, MAX_SLIDER_BOOKS));
        setCategoriesWithBooks(
          rawCategories.map((cat) => ({
            ...cat,
            books: Array.isArray(cat.books)
              ? cat.books.slice(0, MAX_SLIDER_BOOKS)
              : [],
          }))
        );
      })
      .catch(() => {
        setError(HOME_MESSAGES.loadError);
      })
      .finally(() => {
        setLoading(false);
      });
  }, []);

  const handleAddToCart = async (book) => {
    if (!book) return;
    const token = localStorage.getItem("token");
    if (!token) {
      setLoginModalOpen(true);
      return;
    }

    try {
      await ProductService.addToCart(book.id, 1);
      window.dispatchEvent(new CustomEvent("cart-updated"));
      setCartToast({
        type: "success",
        text: HOME_MESSAGES.addToCartSuccess(book.name || book.title),
      });
    } catch (err) {
      if (err?.response?.status === 401) {
        localStorage.removeItem("token");
        setLoginModalOpen(true);
        return;
      }
      setCartToast({
        type: "error",
        text: err?.response?.data?.message || HOME_MESSAGES.addToCartError,
      });
    } finally {
      setTimeout(() => setCartToast({ type: "", text: "" }), TOAST_DURATION_MS);
    }
  };

  return (
    <MainLayout>
      {cartToast.text && (
        <div
          className={`fixed bottom-5 right-5 z-50 max-w-sm px-4 py-3 rounded-xl text-xs font-semibold shadow-lg border ${
            cartToast.type === "success"
              ? "bg-emerald-900 text-white border-emerald-700"
              : "bg-red-800 text-white border-red-600"
          }`}
        >
          {cartToast.text}
        </div>
      )}

      <div className="max-w-7xl mx-auto px-3 sm:px-4 py-6 sm:py-8 space-y-10 sm:space-y-14">
        {/* 1. Banner Quảng Cáo Sách & Trích Dẫn Hay (Admin quản lý) */}
        <HeroBanner />

        {loading ? (
          <div className="grid grid-cols-2 md:grid-cols-4 gap-4">
            {Array.from({ length: SKELETON_COUNT }).map((_, idx) => (
              <div
                key={idx}
                className="bg-white rounded-2xl p-3 border border-stone-200/80 animate-pulse space-y-3"
              >
                <div className="bg-stone-200 rounded-xl aspect-[3/4]" />
                <div className="h-3 bg-stone-200 rounded w-1/2" />
                <div className="h-4 bg-stone-200 rounded w-4/5" />
                <div className="h-8 bg-stone-200 rounded-xl" />
              </div>
            ))}
          </div>
        ) : error ? (
          <div className="p-4 rounded-xl bg-red-50 border border-red-200 text-sm text-red-700">
            {error}
          </div>
        ) : (
          <>
            {/* 2. Slider Sách Mới Về */}
            <BookSliderSection
              {...HOME_SECTIONS_CONFIG.newest}
              books={latestBooks}
              autoPlayInterval={SLIDER_AUTOPLAY_INTERVAL}
              onAddToCart={handleAddToCart}
            />

            {/* 3. Slider Sách Bán Chạy */}
            <BookSliderSection
              {...HOME_SECTIONS_CONFIG.bestseller}
              books={bestsellerBooks}
              autoPlayInterval={SLIDER_AUTOPLAY_INTERVAL}
              onAddToCart={handleAddToCart}
            />

            {/* 4. Slider Top Đánh Giá */}
            <BookSliderSection
              {...HOME_SECTIONS_CONFIG.topRated}
              books={topRatedBooks}
              autoPlayInterval={SLIDER_AUTOPLAY_INTERVAL}
              onAddToCart={handleAddToCart}
            />

            {/* 5. Các kệ sách theo từng danh mục */}
            {categoriesWithBooks.map((category) => (
              <BookSliderSection
                key={category.id}
                id={`category-${category.id}`}
                subtitle={HOME_SECTIONS_CONFIG.category.subtitle}
                title={category.name}
                books={category.books || []}
                viewAllHref={`${HOME_SECTIONS_CONFIG.category.viewAllBaseHref}${category.id}`}
                autoPlayInterval={SLIDER_AUTOPLAY_INTERVAL}
                onAddToCart={handleAddToCart}
              />
            ))}
          </>
        )}
      </div>

      <LoginRequiredModal
        open={loginModalOpen}
        onClose={() => setLoginModalOpen(false)}
      />
    </MainLayout>
  );
}