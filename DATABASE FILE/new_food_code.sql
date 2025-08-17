-- phpMyAdmin SQL Dump (Modified to Indian Dishes & Restaurants)

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
START TRANSACTION;
SET time_zone = "+00:00";

-- Database: `onlinefoodphp`

-- --------------------------------------------------------
-- Table structure for table `admin`
CREATE TABLE `admin` (
  `adm_id` int NOT NULL,
  `username` varchar(222) NOT NULL,
  `password` varchar(222) NOT NULL,
  `email` varchar(222) NOT NULL,
  `code` varchar(222) NOT NULL,
  `date` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=latin1;

INSERT INTO `admin` (`adm_id`, `username`, `password`, `email`, `code`, `date`) VALUES
(1, 'ccbd', '0d89ec971a7bcfe26d68c177a9d53334', 'admin@gmail.com', '', '2023-02-22 07:18:13');

-- --------------------------------------------------------
-- Table structure for table `dishes`
CREATE TABLE `dishes` (
  `d_id` int NOT NULL,
  `rs_id` int NOT NULL,
  `title` varchar(222) NOT NULL,
  `slogan` varchar(222) NOT NULL,
  `price` decimal(10,2) NOT NULL,
  `img` varchar(222) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=latin1;

INSERT INTO `dishes` (`d_id`, `rs_id`, `title`, `slogan`, `price`, `img`) VALUES
(1, 1, 'Butter Chicken', 'Juicy chicken in a rich, creamy tomato gravy — a Delhi classic.', '250.00', 'butter_chicken.jpg'),
(2, 1, 'Paneer Tikka', 'Cottage cheese marinated in spices, grilled to perfection.', '180.00', 'paneer_tikka.jpg'),
(3, 4, 'Masala Dosa', 'Crispy dosa stuffed with spiced potato filling, served with chutney and sambar.', '120.00', 'masala_dosa.jpg'),
(4, 1, 'Chole Bhature', 'Fluffy bhature served with spicy chickpea curry.', '150.00', 'chole_bhature.jpg'),
(5, 2, 'Biryani', 'Aromatic basmati rice cooked with spices and meat or vegetables.', '220.00', 'biryani.jpg'),
(6, 2, 'Dal Makhani', 'Slow-cooked black lentils in creamy butter sauce.', '160.00', 'dal_makhani.jpg'),
(7, 2, 'Tandoori Chicken', 'Char-grilled chicken marinated in yogurt and spices.', '240.00', 'tandoori_chicken.jpg'),
(8, 2, 'Rajma Chawal', 'Red kidney beans curry served with steamed rice.', '140.00', 'rajma_chawal.jpg'),
(9, 3, 'Pav Bhaji', 'Mumbai street-style mashed vegetable curry with buttered pav.', '100.00', 'pav_bhaji.jpg'),
(10, 3, 'Vada Pav', 'Mumbai’s favourite potato fritter burger with chutneys.', '40.00', 'vada_pav.jpg'),
(11, 3, 'Samosa', 'Crispy fried pastry with spicy potato filling.', '25.00', 'samosa.jpg'),
(12, 3, 'Chicken 65', 'Spicy deep-fried chicken bites from South India.', '180.00', 'chicken_65.jpg'),
(13, 4, 'Rogan Josh', 'Kashmiri-style slow-cooked mutton curry.', '300.00', 'rogan_josh.jpg'),
(14, 4, 'Hyderabadi Haleem', 'Rich wheat and meat stew slow-cooked for hours.', '280.00', 'haleem.jpg'),
(15, 4, 'Fish Curry', 'Coastal-style fish curry cooked with coconut and spices.', '260.00', 'fish_curry.jpg'),
(16, 4, 'Aloo Paratha', 'Stuffed flatbread served with butter, curd, and pickle.', '80.00', 'aloo_paratha.jpg');

-- --------------------------------------------------------
-- Table structure for table `restaurant`
CREATE TABLE `restaurant` (
  `rs_id` int NOT NULL,
  `c_id` int NOT NULL,
  `title` varchar(222) NOT NULL,
  `email` varchar(222) NOT NULL,
  `phone` varchar(222) NOT NULL,
  `url` varchar(222) NOT NULL,
  `o_hr` varchar(222) NOT NULL,
  `c_hr` varchar(222) NOT NULL,
  `o_days` varchar(222) NOT NULL,
  `address` text NOT NULL,
  `image` text NOT NULL,
  `date` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=latin1;

INSERT INTO `restaurant` (`rs_id`, `c_id`, `title`, `email`, `phone`, `url`, `o_hr`, `c_hr`, `o_days`, `address`, `image`, `date`) VALUES
(1, 1, 'Biryani House', 'contact@biryanihouse.com', '9876543210', 'www.biryanihouse.com', '10am', '11pm', 'Mon-Sun', 'Karol Bagh, New Delhi', 'biryani_house.jpg', '2025-08-15 08:10:35'),
(2, 2, 'Punjabi Zaika', 'order@punjabizaika.com', '9876501234', 'www.punjabizaika.com', '11am', '10pm', 'Mon-Sun', 'Sector 17, Chandigarh', 'punjabi_zaika.jpg', '2025-08-15 08:06:41'),
(3, 3, 'Mumbai Spice Corner', 'info@mumbaispice.com', '9812345678', 'www.mumbaispice.com', '9am', '10pm', 'Mon-Sun', 'Dadar, Mumbai', 'mumbai_spice.jpg', '2025-08-15 08:04:30'),
(4, 4, 'Taste of India', 'hello@tasteofindia.com', '9823456789', 'www.tasteofindia.com', '8am', '11pm', 'Mon-Sun', 'Park Street, Kolkata', 'taste_of_india.jpg', '2025-08-15 11:01:03');

-- --------------------------------------------------------
-- Table structure for table `res_category`
CREATE TABLE `res_category` (
  `c_id` int NOT NULL,
  `c_name` varchar(222) NOT NULL,
  `date` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=latin1;

INSERT INTO `res_category` (`c_id`, `c_name`, `date`) VALUES
(1, 'North Indian', '2025-08-15 08:07:35'),
(2, 'Punjabi', '2025-08-15 08:07:35'),
(3, 'Street Food', '2025-08-15 08:07:35'),
(4, 'South Indian', '2025-08-15 08:07:35');

COMMIT;
