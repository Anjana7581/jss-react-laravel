import { Route, Routes } from 'react-router-dom';
import Layout from './components/Layout';
import { useRouteEffects } from './lib/hooks';
import Home from './pages/Home';
import Shop from './pages/Shop';
import Product from './pages/Product';
import Cart from './pages/Cart';
import Checkout from './pages/Checkout';
import Payment from './pages/Payment';
import OrderSuccess from './pages/OrderSuccess';
import Contact from './pages/Contact';
import InfoPage from './pages/InfoPage';
import Wishlist from './pages/Wishlist';
import NotFound from './pages/NotFound';
import { SignIn, SignUp, ForgotPassword, ResetPassword } from './pages/Auth';
import AccountHome from './pages/account/AccountHome';
import Orders from './pages/account/Orders';
import OrderDetails from './pages/account/OrderDetails';
import Addresses from './pages/account/Addresses';

export default function App() {
    useRouteEffects();

    return (
        <Layout>
            <Routes>
                <Route path="/" element={<Home />} />
                <Route path="/shop" element={<Shop />} />
                <Route path="/product/:slug" element={<Product />} />
                <Route path="/contact" element={<Contact />} />
                <Route path="/page/:slug" element={<InfoPage />} />
                <Route path="/cart" element={<Cart />} />
                <Route path="/checkout" element={<Checkout />} />
                <Route path="/checkout/payment" element={<Payment />} />
                <Route path="/order/:number" element={<OrderSuccess />} />
                <Route path="/signin" element={<SignIn />} />
                <Route path="/signup" element={<SignUp />} />
                <Route path="/forgot-password" element={<ForgotPassword />} />
                <Route path="/reset-password/:token" element={<ResetPassword />} />
                <Route path="/wishlist" element={<Wishlist />} />
                <Route path="/account" element={<AccountHome />} />
                <Route path="/account/orders" element={<Orders />} />
                <Route path="/account/orders/:number" element={<OrderDetails />} />
                <Route path="/account/addresses" element={<Addresses />} />
                <Route path="*" element={<NotFound />} />
            </Routes>
        </Layout>
    );
}
