-- phpMyAdmin SQL Dump
-- version 5.2.1
-- https://www.phpmyadmin.net/
--
-- Host: 127.0.0.1
-- Generation Time: Dec 09, 2026 at 01:54 AM
-- Server version: 10.4.32-MariaDB
-- PHP Version: 8.2.12

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
START TRANSACTION;
SET time_zone = "+00:00";


/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;

--
-- Database: `ih_portfolio`
--

-- --------------------------------------------------------

--
-- Table structure for table `about_items`
--

CREATE TABLE `about_items` (
  `id` int(10) UNSIGNED NOT NULL,
  `item_type` enum('info','stat','client','testimonial','footer_nav','social') NOT NULL,
  `title` varchar(255) NOT NULL DEFAULT '',
  `body` text DEFAULT NULL,
  `url` varchar(500) NOT NULL DEFAULT '',
  `image_path` varchar(500) NOT NULL DEFAULT '',
  `suffix` varchar(20) NOT NULL DEFAULT '',
  `sort_order` int(11) NOT NULL DEFAULT 0,
  `is_active` tinyint(1) NOT NULL DEFAULT 1
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `about_items`
--

INSERT INTO `about_items` (`id`, `item_type`, `title`, `body`, `url`, `image_path`, `suffix`, `sort_order`, `is_active`) VALUES
(1, 'info', 'Studying', 'B.Sc. (Hons) in CSE, Metropolitan University', '', 'assets/images/icons/calendar.svg', '', 10, 1),
(2, 'info', 'Meet me Physically', 'Kathihara, Rupar Bazar, Gaibandha Sadar, Gaibandha 5700, Bangladesh', '', 'assets/images/icons/map-pin.svg', '', 20, 1),
(3, 'info', 'Via Verbally', '+880 1869 518 682', 'tel:+8801869518682', 'assets/images/icons/phone.svg', '', 30, 1),
(4, 'stat', 'Clubs & Organizations', '6', '', '', '', 10, 1),
(5, 'stat', 'Leadership Roles Held', '10', '', '', '', 20, 1),
(6, 'stat', 'Years of Involvement', '2', '', '', '+', 30, 1),
(7, 'stat', 'Awards and Achievements', '0', '', '', '', 40, 0),
(11, 'client', 'Client 1', '', '', 'assets/images/clients/1.svg', '', 10, 0),
(12, 'client', 'Client 2', '', '', 'assets/images/clients/2.svg', '', 20, 0),
(13, 'client', 'Client 3', '', '', 'assets/images/clients/3.svg', '', 30, 0),
(14, 'client', 'Client 4', '', '', 'assets/images/clients/4.svg', '', 40, 0),
(15, 'client', 'Client 5', '', '', 'assets/images/clients/5.svg', '', 50, 0),
(18, 'testimonial', 'Jane Doe', 'Sample testimonial (hidden).', '', 'assets/images/users/1.jpg', '', 10, 0),
(19, 'testimonial', 'John Smith', 'Sample testimonial (hidden).', '', 'assets/images/users/2.jpg', '', 20, 0),
(20, 'testimonial', 'Michael Brown', 'Sample testimonial (hidden).', '', 'assets/images/users/3.jpg', '', 30, 0),
(21, 'testimonial', 'Emily Johnson', 'Sample testimonial (hidden).', '', 'assets/images/users/4.jpg', '', 40, 0),
(25, 'footer_nav', 'About me', '', 'about.php', '', '', 10, 1),
(26, 'footer_nav', 'Resume', '', 'resume.php', '', '', 20, 1),
(27, 'footer_nav', 'Portfolio', '', 'portfolio.php', '', '', 30, 1),
(28, 'footer_nav', 'Services', '', 'services.php', '', '', 40, 1),
(29, 'footer_nav', 'Blog', '', 'blog.php', '', '', 50, 1),
(32, 'social', 'Facebook', '', '#', 'assets/images/icons/facebook.svg', '', 10, 1),
(33, 'social', 'Linkedin', '', '#', 'assets/images/icons/linkedin.svg', '', 20, 1),
(34, 'social', 'X', '', '#', 'assets/images/icons/x.svg', '', 30, 1),
(35, 'social', 'Instagram', '', '#', 'assets/images/icons/instagram.svg', '', 40, 1),
(36, 'social', 'Github', '', '#', 'assets/images/icons/github.svg', '', 50, 1);

-- --------------------------------------------------------

--
-- Table structure for table `about_messages`
--

CREATE TABLE `about_messages` (
  `id` int(10) UNSIGNED NOT NULL,
  `sender_name` varchar(120) NOT NULL,
  `sender_email` varchar(190) NOT NULL,
  `message` text NOT NULL,
  `is_read` tinyint(1) NOT NULL DEFAULT 0,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `about_messages`
--

INSERT INTO `about_messages` (`id`, `sender_name`, `sender_email`, `message`, `is_read`, `created_at`) VALUES
(1, 'Tonmoy Singha', 'tonmoysinghacsemu@gmail.com', 'hello', 0, '2026-12-08 19:39:45');

-- --------------------------------------------------------

--
-- Table structure for table `about_settings`
--

CREATE TABLE `about_settings` (
  `id` tinyint(3) UNSIGNED NOT NULL DEFAULT 1,
  `page_title` varchar(255) NOT NULL,
  `meta_description` text DEFAULT NULL,
  `meta_keywords` text DEFAULT NULL,
  `header_logo` varchar(500) DEFAULT NULL,
  `header_contact_label` varchar(100) DEFAULT NULL,
  `intro_kicker` varchar(150) DEFAULT NULL,
  `intro_light` varchar(150) DEFAULT NULL,
  `intro_bold` varchar(150) DEFAULT NULL,
  `intro_description` text DEFAULT NULL,
  `client_title` varchar(150) DEFAULT NULL,
  `testimonial_heading` varchar(200) DEFAULT NULL,
  `testimonial_feature_title` varchar(255) DEFAULT NULL,
  `testimonial_feature_image` varchar(500) DEFAULT NULL,
  `footer_title` varchar(255) DEFAULT NULL,
  `footer_email` varchar(190) DEFAULT NULL,
  `footer_copyright` varchar(255) DEFAULT NULL,
  `contact_title` varchar(150) DEFAULT NULL,
  `contact_description` text DEFAULT NULL,
  `show_header` tinyint(1) NOT NULL DEFAULT 1,
  `show_intro` tinyint(1) NOT NULL DEFAULT 1,
  `show_info` tinyint(1) NOT NULL DEFAULT 1,
  `show_stats` tinyint(1) NOT NULL DEFAULT 1,
  `show_clients` tinyint(1) NOT NULL DEFAULT 1,
  `show_testimonials` tinyint(1) NOT NULL DEFAULT 1,
  `show_footer` tinyint(1) NOT NULL DEFAULT 1,
  `show_contact` tinyint(1) NOT NULL DEFAULT 1
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `about_settings`
--

INSERT INTO `about_settings` (`id`, `page_title`, `meta_description`, `meta_keywords`, `header_logo`, `header_contact_label`, `intro_kicker`, `intro_light`, `intro_bold`, `intro_description`, `client_title`, `testimonial_heading`, `testimonial_feature_title`, `testimonial_feature_image`, `footer_title`, `footer_email`, `footer_copyright`, `contact_title`, `contact_description`, `show_header`, `show_intro`, `show_info`, `show_stats`, `show_clients`, `show_testimonials`, `show_footer`, `show_contact`) VALUES
(1, 'Md Ismail Hossen - Personal Portfolio', 'Md Ismail Hossen - Personal Portfolio', 'Md Ismail Hossen, portfolio, CSE student, Metropolitan University, Bangladesh', 'assets/images/logos/logo.svg', 'Get in Touch', 'Md Ismail Hossen', 'CSE Student &', 'Leader', 'I am a B.Sc. (Hons) student in Computer Science and Engineering at Metropolitan University, actively involved in several university clubs and leadership roles. I am willing to work where I can share my knowledge, my plans, and my visions, and I am ready to work with teams in environments that offer new challenges and opportunities.', 'Top Client’s', 'Client’s Speaks', 'Awesome word’s by great Client', 'assets/images/hero/testimonial.jpg', 'Get in Touch', 'ismailmu29179@gmail.com', '© 2026 Md Ismail Hossen. All Rights Reserved', 'Get in touch', 'Get in touch with me today to discuss your project or request more information.', 1, 1, 1, 1, 0, 0, 1, 1);

-- --------------------------------------------------------

--
-- Table structure for table `admins`
--

CREATE TABLE `admins` (
  `id` int(11) NOT NULL,
  `username` varchar(100) NOT NULL,
  `email` varchar(150) NOT NULL,
  `password` varchar(255) NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `admins`
--

INSERT INTO `admins` (`id`, `username`, `email`, `password`, `created_at`) VALUES
(1, 'tonmoysingha', 'tonmoysinghacsemu@gmail.com', '$2y$10$8CDsZWfiJHZ51r3sfNmk4OpL4dsoZ87uJ0jmbnJ9YQWsKEBK0ILDC', '2026-10-05 09:14:01'),
(2, 'ismail_hossen', 'mdismailhossenkhan@gmail.com', '$2y$10$NXDZ87sJSHSgy9yvjfuzSeW1mQ8qiRU1XC8HppRMLIopkfaLqj8wi', '2026-12-08 17:56:46');

-- --------------------------------------------------------

--
-- Table structure for table `blog_detail_blocks`
--

CREATE TABLE `blog_detail_blocks` (
  `id` int(11) NOT NULL,
  `post_id` int(11) NOT NULL,
  `block_type` enum('paragraph','heading','list','quote','image') NOT NULL,
  `content` longtext NOT NULL,
  `image_path` varchar(500) DEFAULT NULL,
  `sort_order` int(11) NOT NULL DEFAULT 0,
  `is_active` tinyint(1) NOT NULL DEFAULT 1
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `blog_detail_blocks`
--

INSERT INTO `blog_detail_blocks` (`id`, `post_id`, `block_type`, `content`, `image_path`, `sort_order`, `is_active`) VALUES
(1, 1, 'paragraph', 'Color is the first thing people notice in a design and often the reason they stay or leave. A poster, a logo or a website can have perfect spacing and still feel wrong because the colors fight each other. The good news is that color is not magic. A few simple rules will take you most of the way.', NULL, 1, 1),
(2, 1, 'heading', 'Start with the Color Wheel', NULL, 2, 1),
(3, 1, 'paragraph', 'The color wheel arranges hues in a circle so you can see how they relate. Three relationships cover most everyday work:', NULL, 3, 1),
(4, 1, 'list', 'Complementary: colors opposite each other, such as blue and orange. They create strong contrast and energy.\r\nAnalogous: colors next to each other, such as blue, teal and green. They feel calm and harmonious.\r\nTriadic: three colors evenly spaced around the wheel. They are vibrant but need careful balance.', NULL, 4, 1),
(5, 1, 'heading', 'Use the 60-30-10 Rule', NULL, 5, 1),
(6, 1, 'paragraph', 'A palette becomes easy to manage when you give each color a job. Use a dominant color for about 60 percent of the design, a secondary color for 30 percent, and an accent for the final 10 percent. The accent is what you use for buttons, key words or a single highlighted shape, so it should be the boldest color in the set.', NULL, 6, 1),
(7, 1, 'heading', 'Check Contrast Before You Fall in Love', NULL, 7, 1),
(8, 1, 'paragraph', 'A beautiful palette is useless if people cannot read the text. The WCAG accessibility guidelines recommend a contrast ratio of at least 4.5:1 for normal text and 3:1 for large text. Free tools let you paste two color codes and see the ratio instantly. Always test your text and background pairs, especially light gray on white, which is the most common mistake.', NULL, 8, 1),
(9, 1, 'quote', 'Color does not decorate a design. It tells people where to look and how to feel.', NULL, 9, 1),
(10, 1, 'heading', 'Think About Meaning and Context', NULL, 10, 1),
(11, 1, 'paragraph', 'Colors carry associations, and those change between cultures and industries. Blue often suggests trust, which is why banks and tech companies use it. Red signals urgency or energy. Green suggests growth or nature. Before choosing, ask who will see the design and what feeling it should create.', NULL, 11, 1),
(12, 1, 'heading', 'A Simple Workflow You Can Follow', NULL, 12, 1),
(13, 1, 'list', 'Pick one main color that matches the mood of the project.\r\nAdd a neutral for backgrounds and text, such as off-white or dark charcoal.\r\nChoose one accent color for actions and highlights.\r\nCheck contrast, then view the design in grayscale to make sure the hierarchy still works.\r\nSave your palette as hex codes so every future design stays consistent.', NULL, 13, 1),
(14, 1, 'paragraph', 'Good color choices come from practice. Collect palettes you like, study why they work, and limit yourself to three or four colors per project. Constraints are what make a design look intentional.', NULL, 14, 1),
(15, 2, 'paragraph', 'A logo is a small piece of design that has to do a big job. It appears on a club banner, a phone screen, a certificate and a social media profile picture, all at very different sizes. Designing one is less about drawing something fancy and more about solving a clear problem.', NULL, 1, 1),
(16, 2, 'heading', 'Step 1: Understand the Brand', NULL, 2, 1),
(17, 2, 'paragraph', 'Before opening any software, write down what the logo represents. Who is it for? What should people feel when they see it? Choose three keywords, such as modern, friendly and reliable. These words guide every decision and help you explain your choices to a client or a committee.', NULL, 3, 1),
(18, 2, 'heading', 'Step 2: Sketch Many Ideas on Paper', NULL, 4, 1),
(19, 2, 'paragraph', 'Paper is faster than a computer for exploring ideas. Fill a page with small rough sketches without judging them. Try letters, simple icons and combinations of both. Your first few ideas are usually the obvious ones, so keep going until you find something less expected.', NULL, 5, 1),
(20, 2, 'heading', 'Step 3: Build It with Shapes and a Grid', NULL, 6, 1),
(21, 2, 'paragraph', 'Choose your strongest sketches and rebuild them digitally using basic shapes. Circles, squares and straight lines keep a logo clean. Construction grids and guides help you keep curves consistent, align elements and balance the spacing between letters.', NULL, 7, 1),
(22, 2, 'quote', 'A great logo is simple enough to draw from memory and strong enough to survive at any size.', NULL, 8, 1),
(23, 2, 'heading', 'Step 4: Test It in Real Situations', NULL, 9, 1),
(24, 2, 'list', 'Shrink it to the size of a small app icon and check it is still readable.\r\nView it in one color, black on white and white on black.\r\nPlace it on a photo background, a poster and a social media profile.\r\nAsk someone unfamiliar with the project what they think it represents.', NULL, 10, 1),
(25, 2, 'heading', 'Step 5: Deliver the Right Files', NULL, 11, 1),
(26, 2, 'paragraph', 'Always keep the master version as a vector file, such as SVG or AI, because vectors scale without losing quality. Export PNG versions with transparent backgrounds for everyday use, and prepare light and dark variants. A short note describing the colors and minimum size makes the logo easier for others to use correctly.', NULL, 12, 1),
(27, 2, 'paragraph', 'The best logos are rarely complicated. Focus on a clear idea, strong shapes and thorough testing, and the design will work wherever it appears.', NULL, 13, 1),
(28, 3, 'paragraph', 'Whether it is for a university event, a club activity or a campaign, a poster has only a few seconds to catch attention. People glance at it while walking past, so the message must be clear immediately. Strong posters rely on a few fundamentals rather than complicated effects.', NULL, 1, 1),
(29, 3, 'heading', 'Create a Clear Visual Hierarchy', NULL, 2, 1),
(30, 3, 'paragraph', 'Hierarchy means guiding the eye through the poster in a deliberate order. The title should be the largest element, followed by the date and place, then supporting details. If everything is the same size and weight, nothing stands out and the viewer moves on.', NULL, 3, 1),
(31, 3, 'heading', 'Choose Fonts with Purpose', NULL, 4, 1),
(32, 3, 'list', 'Use no more than two typefaces: one for headings and one for body text.\r\nPick a bold, readable font for the title and a simple one for details.\r\nAvoid decorative script fonts for important information.\r\nKeep line lengths short and leave comfortable space between lines.', NULL, 5, 1),
(33, 3, 'heading', 'Let the Layout Breathe', NULL, 6, 1),
(34, 3, 'paragraph', 'White space, also called negative space, is not wasted space. It separates groups of information and makes the whole poster feel organized and professional. Beginners often fill every gap with text and images, which makes the design noisy. Leave generous margins and align elements to a consistent grid.', NULL, 7, 1),
(35, 3, 'quote', 'If you try to say everything on a poster, people will remember nothing.', NULL, 8, 1),
(36, 3, 'heading', 'Use Images and Color Carefully', NULL, 9, 1),
(37, 3, 'paragraph', 'Choose one strong image or graphic instead of many small ones, and make sure it is high resolution. Limit yourself to two or three colors and make the text contrast sharply with its background. A single bright accent color works well for a call to action such as a date or a registration link.', NULL, 10, 1),
(38, 3, 'heading', 'Checklist Before You Print', NULL, 11, 1),
(39, 3, 'list', 'Is the main message readable from three meters away?\r\nAre the date, time, venue and contact details correct?\r\nIs the resolution at least 300 DPI for print?\r\nDo you have margins for trimming, and is the file exported in the right size?', NULL, 12, 1),
(40, 3, 'paragraph', 'Practice by redesigning posters you see around you and ask what you would simplify. With a clear hierarchy, careful typography and plenty of space, even a basic poster can look polished.', NULL, 13, 1),
(41, 4, 'paragraph', 'People visit websites on phones, tablets, laptops and large monitors. A site that looks perfect on one device but breaks on another loses visitors quickly. Responsive web design solves this by letting a single website adapt to the size of the screen.', NULL, 1, 1),
(42, 4, 'heading', 'The Three Building Blocks', NULL, 2, 1),
(43, 4, 'list', 'Flexible layouts: use percentages, flexbox or CSS grid instead of fixed pixel widths.\r\nFlexible media: make images scale with max-width: 100% so they never overflow their container.\r\nMedia queries: apply different CSS rules depending on the screen width.', NULL, 3, 1),
(44, 4, 'heading', 'Do Not Forget the Viewport Tag', NULL, 4, 1),
(45, 4, 'paragraph', 'Mobile browsers need to know how to size the page. Add the viewport meta tag inside the head of your HTML so the page matches the device width. Without it, phones often show a tiny zoomed-out desktop version.', NULL, 5, 1),
(46, 4, 'heading', 'Design Mobile First', NULL, 6, 1),
(47, 4, 'paragraph', 'Mobile first means writing your base CSS for small screens and then adding media queries for larger ones. This keeps your code simpler, forces you to prioritize the most important content, and usually performs better on slower connections. Start with a single column and expand to two or three columns as space allows.', NULL, 7, 1),
(48, 4, 'quote', 'Design for the smallest screen first and the larger layouts become an enhancement, not a rescue.', NULL, 8, 1),
(49, 4, 'heading', 'Practical Tips', NULL, 9, 1),
(50, 4, 'list', 'Use relative units such as rem and percentages for text and spacing.\r\nMake buttons and links large enough to tap comfortably with a thumb.\r\nCompress images and serve appropriately sized files to reduce loading time.\r\nTest on real devices as well as the browser\'s device toolbar.\r\nPick breakpoints based on where your content breaks, not on specific phone models.', NULL, 10, 1),
(51, 4, 'paragraph', 'Responsive design is now the default expectation, not an extra feature. Learn flexbox and grid well, test often, and your websites will feel comfortable on any screen.', NULL, 11, 1),
(52, 5, 'paragraph', 'When you type an address into your browser and press Enter, a surprising amount happens in under a second. Understanding this journey is the foundation of web development, and it makes every language and framework easier to learn.', NULL, 1, 1),
(53, 5, 'heading', 'Step 1: The Browser Sends a Request', NULL, 2, 1),
(54, 5, 'paragraph', 'The browser finds the server that hosts the website using the domain name system, which works like a phone book for the internet. It then sends an HTTP request asking for a page, for example the home page or a blog post.', NULL, 3, 1),
(55, 5, 'heading', 'Step 2: The Server Processes It', NULL, 4, 1),
(56, 5, 'paragraph', 'The web server receives the request and decides what to do. For a static page it simply returns an HTML file. For a dynamic site, such as a portfolio with a blog, it runs code written in a language like PHP. That code can read the request, check who the visitor is and prepare the right response.', NULL, 5, 1),
(57, 5, 'heading', 'Step 3: The Database Provides the Data', NULL, 6, 1),
(58, 5, 'paragraph', 'Dynamic sites store their content, such as blog posts, settings and messages, in a database like MySQL. The server code sends a query, receives the matching rows and merges them into an HTML page. This is why an admin can add a new article without editing any code.', NULL, 7, 1),
(59, 5, 'quote', 'The browser asks, the server thinks and the database remembers.', NULL, 8, 1),
(60, 5, 'heading', 'Step 4: The Browser Shows the Result', NULL, 9, 1),
(61, 5, 'paragraph', 'The server sends the finished HTML back, along with links to CSS for styling and JavaScript for behavior. The browser downloads these files, builds the page and displays it. JavaScript can then make the page interactive without reloading everything.', NULL, 10, 1),
(62, 5, 'heading', 'Keep It Secure', NULL, 11, 1),
(63, 5, 'list', 'Use prepared statements for database queries to prevent SQL injection.\r\nEscape any user content before printing it on a page to avoid cross-site scripting.\r\nProtect forms with tokens and validate input on the server, not only in the browser.\r\nStore passwords as hashes, never as plain text.\r\nServe the site over HTTPS.', NULL, 12, 1),
(64, 5, 'paragraph', 'Once you can picture this request and response cycle, concepts like routing, APIs and content management systems become much clearer. Build a small project that stores and displays data, and you will see every part of the cycle in action.', NULL, 13, 1);

-- --------------------------------------------------------

--
-- Table structure for table `blog_detail_settings`
--

CREATE TABLE `blog_detail_settings` (
  `setting_key` varchar(80) NOT NULL,
  `setting_value` text NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `blog_detail_settings`
--

INSERT INTO `blog_detail_settings` (`setting_key`, `setting_value`) VALUES
('hero_fallback', 'assets/images/blog/large.jpg'),
('reading_minutes', '4'),
('share_facebook', '1'),
('share_linkedin', '1'),
('share_title', 'Share:'),
('share_x', '1'),
('show_article', '1'),
('show_contact', '1'),
('show_footer', '1'),
('show_header', '1'),
('show_share', '1');

-- --------------------------------------------------------

--
-- Table structure for table `blog_page_links`
--

CREATE TABLE `blog_page_links` (
  `id` int(11) NOT NULL,
  `label` varchar(100) NOT NULL,
  `url` varchar(500) NOT NULL,
  `sort_order` int(11) DEFAULT 0,
  `is_active` tinyint(1) DEFAULT 1
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `blog_page_links`
--

INSERT INTO `blog_page_links` (`id`, `label`, `url`, `sort_order`, `is_active`) VALUES
(1, 'About me', 'about.php', 1, 1),
(2, 'Resume', 'resume.php', 2, 1),
(3, 'Portfolio', 'portfolio.php', 3, 1),
(4, 'Services', 'services.php', 4, 1),
(5, 'Blog', 'blog.php', 5, 1);

-- --------------------------------------------------------

--
-- Table structure for table `blog_page_messages`
--

CREATE TABLE `blog_page_messages` (
  `id` int(11) NOT NULL,
  `sender_name` varchar(120) NOT NULL,
  `sender_email` varchar(190) NOT NULL,
  `body` text NOT NULL,
  `is_read` tinyint(1) DEFAULT 0,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `blog_page_posts`
--

CREATE TABLE `blog_page_posts` (
  `id` int(11) NOT NULL,
  `title` varchar(255) NOT NULL,
  `author` varchar(120) NOT NULL DEFAULT 'Admin',
  `publish_date` date NOT NULL,
  `image_path` varchar(500) NOT NULL,
  `details_url` varchar(500) NOT NULL,
  `sort_order` int(11) NOT NULL DEFAULT 0,
  `is_active` tinyint(1) NOT NULL DEFAULT 1,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `blog_page_posts`
--

INSERT INTO `blog_page_posts` (`id`, `title`, `author`, `publish_date`, `image_path`, `details_url`, `sort_order`, `is_active`, `created_at`) VALUES
(1, 'Color Theory for Designers: Choosing Palettes That Actually Work', 'Md Ismail Hossen', '2026-09-14', 'assets/uploads/blog-details/f31a2b3b203049d8eb2461908b702144.jpg', 'blog-details.php?id=1', 1, 1, '2026-12-08 06:00:00'),
(2, 'From Sketch to Symbol: How a Good Logo Is Designed', 'Md Ismail Hossen', '2026-10-03', 'assets/uploads/blog-details/ff9c73912a33445be460655fe0aab1b2.jpg', 'blog-details.php?id=2', 2, 1, '2026-12-08 06:00:00'),
(3, 'Posters That Get Noticed: Layout and Typography Basics', 'Md Ismail Hossen', '2026-10-21', 'assets/uploads/blog-details/faafb7e18c4561447fe73a6cae314006.jpg', 'blog-details.php?id=3', 3, 1, '2026-12-08 06:00:00'),
(4, 'Responsive Web Design: Making One Website Work on Every Screen', 'Md Ismail Hossen', '2026-11-09', 'assets/uploads/blog-details/6e320bffe6d5af4e2e3020b0edaffb65.jpg', 'blog-details.php?id=4', 4, 1, '2026-12-08 06:00:00'),
(5, 'How a Website Really Works: Browser, Server and Database', 'Md Ismail Hossen', '2026-12-01', 'assets/uploads/blog-details/e8a8da659c632c755cc6b7ea379a64e9.jpg', 'blog-details.php?id=5', 5, 1, '2026-12-08 06:00:00');

-- --------------------------------------------------------

--
-- Table structure for table `blog_page_settings`
--

CREATE TABLE `blog_page_settings` (
  `setting_key` varchar(80) NOT NULL,
  `setting_value` text NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `blog_page_settings`
--

INSERT INTO `blog_page_settings` (`setting_key`, `setting_value`) VALUES
('blog_title', 'The Blog'),
('contact_button', 'Get in Touch'),
('copyright', '© 2026 Md Ismail Hossen. All Rights Reserved'),
('footer_email', 'ismailmu29179@gmail.com'),
('footer_title', 'Get in Touch'),
('logo', 'assets/images/logos/logo.svg'),
('meta_description', 'Explore my latest articles and insights.'),
('meta_keywords', 'blog, technology, design, portfolio'),
('modal_desc', 'Get in touch with me today to discuss your project or request more information.'),
('modal_title', 'Get in touch'),
('page_title', 'Blog | Md Ismail Hossen'),
('show_blog', '1'),
('show_contact', '1'),
('show_footer', '1'),
('show_header', '1'),
('show_marquee', '1'),
('show_social', '1');

-- --------------------------------------------------------

--
-- Table structure for table `blog_page_social`
--

CREATE TABLE `blog_page_social` (
  `id` int(11) NOT NULL,
  `label` varchar(100) NOT NULL,
  `url` varchar(500) NOT NULL,
  `icon_path` varchar(500) NOT NULL,
  `sort_order` int(11) DEFAULT 0,
  `is_active` tinyint(1) DEFAULT 1
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `blog_page_social`
--

INSERT INTO `blog_page_social` (`id`, `label`, `url`, `icon_path`, `sort_order`, `is_active`) VALUES
(1, 'Facebook', '#', 'assets/images/icons/facebook.svg', 1, 1),
(2, 'Linkedin', '#', 'assets/images/icons/linkedin.svg', 2, 1),
(3, 'X', '#', 'assets/images/icons/x.svg', 3, 1),
(4, 'Instagram', '#', 'assets/images/icons/instagram.svg', 4, 1),
(5, 'Github', '#', 'assets/images/icons/github.svg', 5, 1);

-- --------------------------------------------------------

--
-- Table structure for table `pd_contact_messages`
--

CREATE TABLE `pd_contact_messages` (
  `id` int(10) UNSIGNED NOT NULL,
  `name` varchar(120) NOT NULL,
  `email` varchar(190) NOT NULL,
  `message` text NOT NULL,
  `is_read` tinyint(1) NOT NULL DEFAULT 0,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `pd_contact_messages`
--

INSERT INTO `pd_contact_messages` (`id`, `name`, `email`, `message`, `is_read`, `created_at`) VALUES
(1, 'Tonmoy Singha', 'tonmoysinghacsemu@gmail.com', 'hello', 0, '2026-12-08 19:41:25');

-- --------------------------------------------------------

--
-- Table structure for table `pd_content`
--

CREATE TABLE `pd_content` (
  `id` int(10) UNSIGNED NOT NULL,
  `project_id` int(10) UNSIGNED NOT NULL,
  `content_type` enum('paragraph','image') NOT NULL DEFAULT 'paragraph',
  `body` text DEFAULT NULL,
  `image_path` varchar(500) NOT NULL DEFAULT '',
  `image_alt` varchar(255) NOT NULL DEFAULT '',
  `sort_order` int(11) NOT NULL DEFAULT 0,
  `is_active` tinyint(1) NOT NULL DEFAULT 1
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `pd_content`
--

INSERT INTO `pd_content` (`id`, `project_id`, `content_type`, `body`, `image_path`, `image_alt`, `sort_order`, `is_active`) VALUES
(1, 1, 'paragraph', 'Widdizy Smart Home App Development is a groundbreaking project that aims to revolutionize the way we interact with our living spaces. With a focus on enhancing comfort, convenience, and security, Widdizy offers a comprehensive suite of features designed to streamline daily routines and provide peace of mind.', '', '', 10, 1),
(2, 1, 'paragraph', 'Through seamless integration with IoT (Internet of Things) technology, the Widdizy app allows users to control various aspects of their home environment remotely. From adjusting thermostat settings and managing lighting preferences to monitoring security cameras and accessing smart appliances, Widdizy puts the power of home automation in the palm of your hand.', '', '', 20, 1),
(3, 1, 'paragraph', 'One of the key highlights of the Widdizy app is its intuitive user interface, which prioritizes simplicity and ease of use. Whether you are a tech-savvy enthusiast or a first-time user, navigating the app is effortless, thanks to its clean design and intuitive navigation.', '', '', 30, 1),
(4, 1, 'image', NULL, 'assets/images/portfolio/1.jpg', 'Widdizy project image 1', 40, 1),
(5, 1, 'image', NULL, 'assets/images/portfolio/2.jpg', 'Widdizy project image 2', 41, 1),
(6, 1, 'image', NULL, 'assets/images/portfolio/3.jpg', 'Widdizy project image 3', 42, 1),
(7, 1, 'paragraph', 'In addition to its practical functionalities, Widdizy also offers advanced features such as personalized automation routines and integration with voice assistants like Amazon Alexa and Google Assistant. This allows users to create custom scenarios tailored to their unique needs and preferences, further enhancing the overall smart home experience.', '', '', 50, 1),
(8, 1, 'paragraph', 'With Widdizy Smart Home App Development, the future of home automation is here. Experience the convenience, comfort, and security of a truly intelligent living space with Widdizy.', '', '', 60, 1),
(9, 2, 'paragraph', 'A concept brand identity for a slow roasted coffee label, covering logo, colour palette, packaging and business cards.', '', '', 10, 1),
(10, 2, 'paragraph', 'The goal was a warm and recognisable identity. A simple bean mark works on small cups as well as large signs.', '', '', 20, 1),
(11, 2, 'image', NULL, 'assets/uploads/portfolio-details/shona-bean-1.jpg', 'Shona Bean Coffee Branding image 1', 31, 1),
(12, 2, 'image', NULL, 'assets/uploads/portfolio-details/shona-bean-2.jpg', 'Shona Bean Coffee Branding image 2', 32, 1),
(13, 2, 'paragraph', 'Deep green, cream and burnt orange keep every touchpoint consistent, with Anton for headlines and DM Sans for body text.', '', '', 40, 1),
(14, 3, 'paragraph', 'A concept poster series for a winter music festival, built around rhythm, waves and sound.', '', '', 10, 1),
(15, 3, 'paragraph', 'Each poster has its own colour mood and pattern while sharing the same title placement.', '', '', 20, 1),
(16, 3, 'image', NULL, 'assets/uploads/portfolio-details/sur-taranga-1.jpg', 'Sur Taranga Music Fest Posters image 1', 31, 1),
(17, 3, 'image', NULL, 'assets/uploads/portfolio-details/sur-taranga-2.jpg', 'Sur Taranga Music Fest Posters image 2', 32, 1),
(18, 3, 'paragraph', 'Bold condensed type keeps the event name readable from a distance, both in print and on social media.', '', '', 40, 1),
(19, 4, 'paragraph', 'A concept packaging design for a herbal skincare range of face wash, serum and cream.', '', '', 10, 1),
(20, 4, 'paragraph', 'The design uses soft natural colours and generous space to feel calm and clean.', '', '', 20, 1),
(21, 4, 'image', NULL, 'assets/uploads/portfolio-details/neem-skincare-1.jpg', 'Neem Skincare Packaging image 1', 31, 1),
(22, 4, 'image', NULL, 'assets/uploads/portfolio-details/neem-skincare-2.jpg', 'Neem Skincare Packaging image 2', 32, 1),
(23, 4, 'paragraph', 'A shared label layout makes the three products look like one family while each stays easy to identify.', '', '', 40, 1),
(24, 5, 'paragraph', 'A concept online gadget store design with a clear hero offer, product grid and simple cart.', '', '', 10, 1),
(25, 5, 'paragraph', 'The home page puts the main offer first and lets visitors compare products at a glance.', '', '', 20, 1),
(26, 5, 'image', NULL, 'assets/uploads/portfolio-details/gadgetghor-1.jpg', 'GadgetGhor E-commerce Website image 1', 31, 1),
(27, 5, 'image', NULL, 'assets/uploads/portfolio-details/gadgetghor-2.jpg', 'GadgetGhor E-commerce Website image 2', 32, 1),
(28, 5, 'paragraph', 'The mobile cart screen keeps the total and the checkout button visible so ordering takes fewer steps.', '', '', 40, 1),
(29, 6, 'paragraph', 'A concept dashboard design for managing students, courses and attendance from one place.', '', '', 10, 1),
(30, 6, 'paragraph', 'A dark layout with a fixed sidebar keeps navigation predictable and the key numbers easy to scan.', '', '', 20, 1),
(31, 6, 'image', NULL, 'assets/uploads/portfolio-details/campusdesk-1.jpg', 'CampusDesk Student Dashboard image 1', 31, 1),
(32, 6, 'image', NULL, 'assets/uploads/portfolio-details/campusdesk-2.jpg', 'CampusDesk Student Dashboard image 2', 32, 1),
(33, 6, 'paragraph', 'Charts and a student list present sample data in a way that makes low attendance easy to notice.', '', '', 40, 1);

-- --------------------------------------------------------

--
-- Table structure for table `pd_footer_links`
--

CREATE TABLE `pd_footer_links` (
  `id` int(10) UNSIGNED NOT NULL,
  `label` varchar(100) NOT NULL,
  `url` varchar(500) NOT NULL,
  `sort_order` int(11) NOT NULL DEFAULT 0,
  `is_active` tinyint(1) NOT NULL DEFAULT 1
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `pd_footer_links`
--

INSERT INTO `pd_footer_links` (`id`, `label`, `url`, `sort_order`, `is_active`) VALUES
(1, 'About me', 'about.php', 1, 1),
(2, 'Resume', 'resume.php', 2, 1),
(3, 'Portfolio', 'portfolio.php', 3, 1),
(4, 'Services', 'services.php', 4, 1),
(5, 'Blog', 'blog.php', 5, 1);

-- --------------------------------------------------------

--
-- Table structure for table `pd_projects`
--

CREATE TABLE `pd_projects` (
  `id` int(10) UNSIGNED NOT NULL,
  `slug` varchar(160) NOT NULL,
  `project_date` date DEFAULT NULL,
  `client_name` varchar(150) NOT NULL DEFAULT '',
  `project_label` varchar(150) NOT NULL DEFAULT '',
  `title` varchar(255) NOT NULL,
  `hero_image` varchar(500) NOT NULL DEFAULT '',
  `hero_alt` varchar(255) NOT NULL DEFAULT '',
  `back_url` varchar(500) NOT NULL DEFAULT 'portfolio.php',
  `sort_order` int(11) NOT NULL DEFAULT 0,
  `is_active` tinyint(1) NOT NULL DEFAULT 1
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `pd_projects`
--

INSERT INTO `pd_projects` (`id`, `slug`, `project_date`, `client_name`, `project_label`, `title`, `hero_image`, `hero_alt`, `back_url`, `sort_order`, `is_active`) VALUES
(1, 'widdizy-smart-home', '2023-09-21', 'Aron Willy', 'Widdizy', 'Widdizy smart home App Development', 'assets/images/portfolio/1.jpg', 'Widdizy smart home', 'portfolio.php', 1, 0),
(2, 'shona-bean', '2026-07-12', 'Concept Project', 'Brand Identity', 'Shona Bean Coffee Branding', 'assets/uploads/portfolio/shona-bean.jpg', 'Shona Bean Coffee Branding', 'portfolio.php', 10, 1),
(3, 'sur-taranga', '2026-08-05', 'Concept Project', 'Poster Series', 'Sur Taranga Music Fest Posters', 'assets/uploads/portfolio/sur-taranga.jpg', 'Sur Taranga Music Fest Posters', 'portfolio.php', 20, 1),
(4, 'neem-skincare', '2026-09-18', 'Concept Project', 'Packaging Design', 'Neem Skincare Packaging', 'assets/uploads/portfolio/neem-skincare.jpg', 'Neem Skincare Packaging', 'portfolio.php', 30, 1),
(5, 'gadgetghor', '2026-10-10', 'Concept Project', 'Online Store UI', 'GadgetGhor E-commerce Website', 'assets/uploads/portfolio/gadgetghor.jpg', 'GadgetGhor E-commerce Website', 'portfolio.php', 40, 1),
(6, 'campusdesk', '2026-11-20', 'Concept Project', 'Admin Dashboard UI', 'CampusDesk Student Dashboard', 'assets/uploads/portfolio/campusdesk.jpg', 'CampusDesk Student Dashboard', 'portfolio.php', 50, 1);

-- --------------------------------------------------------

--
-- Table structure for table `pd_settings`
--

CREATE TABLE `pd_settings` (
  `id` tinyint(3) UNSIGNED NOT NULL,
  `page_title` varchar(200) NOT NULL,
  `meta_description` text DEFAULT NULL,
  `meta_keywords` text DEFAULT NULL,
  `logo_path` varchar(500) NOT NULL,
  `contact_button` varchar(100) NOT NULL,
  `footer_heading` varchar(200) NOT NULL,
  `marquee_email` varchar(190) NOT NULL,
  `copyright_text` varchar(255) NOT NULL,
  `contact_heading` varchar(200) NOT NULL,
  `contact_description` text DEFAULT NULL,
  `show_header` tinyint(1) NOT NULL DEFAULT 1,
  `show_footer` tinyint(1) NOT NULL DEFAULT 1,
  `show_social` tinyint(1) NOT NULL DEFAULT 1,
  `show_contact` tinyint(1) NOT NULL DEFAULT 1,
  `show_marquee` tinyint(1) NOT NULL DEFAULT 1
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `pd_settings`
--

INSERT INTO `pd_settings` (`id`, `page_title`, `meta_description`, `meta_keywords`, `logo_path`, `contact_button`, `footer_heading`, `marquee_email`, `copyright_text`, `contact_heading`, `contact_description`, `show_header`, `show_footer`, `show_social`, `show_contact`, `show_marquee`) VALUES
(1, 'Project Details | Md Ismail Hossen', 'Md Ismail Hossen - Project Details', 'portfolio, projects', 'assets/images/logos/logo.svg', 'Get in Touch', 'Get in Touch', 'ismailmu29179@gmail.com', '© 2026 Md Ismail Hossen. All Rights Reserved', 'Get in touch', 'Get in touch with me today to discuss your project or request more information.', 1, 1, 1, 1, 1);

-- --------------------------------------------------------

--
-- Table structure for table `pd_social_links`
--

CREATE TABLE `pd_social_links` (
  `id` int(10) UNSIGNED NOT NULL,
  `label` varchar(100) NOT NULL,
  `url` varchar(500) NOT NULL,
  `icon_path` varchar(500) NOT NULL,
  `sort_order` int(11) NOT NULL DEFAULT 0,
  `is_active` tinyint(1) NOT NULL DEFAULT 1
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `pd_social_links`
--

INSERT INTO `pd_social_links` (`id`, `label`, `url`, `icon_path`, `sort_order`, `is_active`) VALUES
(1, 'Facebook', '#', 'assets/images/icons/facebook.svg', 1, 1),
(2, 'Linkedin', '#', 'assets/images/icons/linkedin.svg', 2, 1),
(3, 'X', '#', 'assets/images/icons/x.svg', 3, 1),
(4, 'Instagram', '#', 'assets/images/icons/instagram.svg', 4, 1),
(5, 'Github', '#', 'assets/images/icons/github.svg', 5, 1);

-- --------------------------------------------------------

--
-- Table structure for table `portfolio_home_messages`
--

CREATE TABLE `portfolio_home_messages` (
  `id` bigint(20) UNSIGNED NOT NULL,
  `name` varchar(120) NOT NULL,
  `email` varchar(190) NOT NULL,
  `message` text NOT NULL,
  `is_read` tinyint(1) NOT NULL DEFAULT 0,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `portfolio_home_messages`
--

INSERT INTO `portfolio_home_messages` (`id`, `name`, `email`, `message`, `is_read`, `created_at`) VALUES
(1, 'Tonmoy Singha', 'tonmoysinghacsemu@gmail.com', 'Hi, Whatsup', 0, '2026-12-08 19:39:03');

-- --------------------------------------------------------

--
-- Table structure for table `portfolio_home_nav`
--

CREATE TABLE `portfolio_home_nav` (
  `id` tinyint(3) UNSIGNED NOT NULL,
  `nav_key` varchar(30) NOT NULL,
  `label` varchar(80) NOT NULL,
  `description` varchar(255) NOT NULL DEFAULT '',
  `url` varchar(255) NOT NULL,
  `is_active` tinyint(1) NOT NULL DEFAULT 1
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `portfolio_home_nav`
--

INSERT INTO `portfolio_home_nav` (`id`, `nav_key`, `label`, `description`, `url`, `is_active`) VALUES
(1, 'about', 'About me', '', 'about.php', 1),
(2, 'portfolio', 'Portfolio', 'Discover my latest creative projects.', 'portfolio.php', 1),
(3, 'blog', 'Blog', 'Explore my latest articles and insights.', 'blog.php', 1),
(4, 'resume', 'Resume', '', 'resume.php', 1),
(5, 'services', 'Services', '', 'services.php', 1);

-- --------------------------------------------------------

--
-- Table structure for table `portfolio_home_settings`
--

CREATE TABLE `portfolio_home_settings` (
  `id` tinyint(3) UNSIGNED NOT NULL,
  `page_title` varchar(180) NOT NULL,
  `meta_description` varchar(500) NOT NULL,
  `meta_keywords` varchar(500) NOT NULL,
  `logo_path` varchar(255) NOT NULL,
  `hero_path` varchar(255) NOT NULL,
  `hero_alt` varchar(180) NOT NULL,
  `intro_name` varchar(180) NOT NULL,
  `contact_button` varchar(100) NOT NULL,
  `contact_title` varchar(180) NOT NULL,
  `contact_description` text NOT NULL,
  `marquee_email` varchar(190) NOT NULL,
  `show_logo` tinyint(1) NOT NULL DEFAULT 1,
  `show_hero` tinyint(1) NOT NULL DEFAULT 1,
  `show_navigation` tinyint(1) NOT NULL DEFAULT 1,
  `show_social` tinyint(1) NOT NULL DEFAULT 1,
  `show_marquee` tinyint(1) NOT NULL DEFAULT 1,
  `show_contact` tinyint(1) NOT NULL DEFAULT 1,
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `portfolio_home_settings`
--

INSERT INTO `portfolio_home_settings` (`id`, `page_title`, `meta_description`, `meta_keywords`, `logo_path`, `hero_path`, `hero_alt`, `intro_name`, `contact_button`, `contact_title`, `contact_description`, `marquee_email`, `show_logo`, `show_hero`, `show_navigation`, `show_social`, `show_marquee`, `show_contact`, `updated_at`) VALUES
(1, 'Md Ismail Hossen - Personal Portfolio', 'Md Ismail Hossen - Personal Portfolio', 'Md Ismail Hossen, portfolio, CSE student, Metropolitan University, Bangladesh', 'assets/images/logos/logo.svg', 'assets/images/hero/person.png', 'Portrait', 'Md Ismail Hossen', 'Get in Touch', 'Get in touch', 'Get in touch with me today to discuss your project or request more information.', 'ismailmu29179@gmail.com', 1, 1, 1, 1, 1, 1, '2026-11-02 08:51:52');

-- --------------------------------------------------------

--
-- Table structure for table `portfolio_home_social`
--

CREATE TABLE `portfolio_home_social` (
  `id` tinyint(3) UNSIGNED NOT NULL,
  `social_key` varchar(30) NOT NULL,
  `label` varchar(60) NOT NULL,
  `url` varchar(500) NOT NULL,
  `icon_path` varchar(255) NOT NULL,
  `is_active` tinyint(1) NOT NULL DEFAULT 1
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `portfolio_home_social`
--

INSERT INTO `portfolio_home_social` (`id`, `social_key`, `label`, `url`, `icon_path`, `is_active`) VALUES
(1, 'facebook', 'Facebook', '#', 'assets/images/icons/facebook.svg', 1),
(2, 'linkedin', 'Linkedin', '#', 'assets/images/icons/linkedin.svg', 1),
(3, 'x', 'X', '#', 'assets/images/icons/x.svg', 1),
(4, 'instagram', 'Instagram', '#', 'assets/images/icons/instagram.svg', 1),
(5, 'github', 'Github', '#', 'assets/images/icons/github.svg', 1);

-- --------------------------------------------------------

--
-- Table structure for table `portfolio_page_items`
--

CREATE TABLE `portfolio_page_items` (
  `id` int(11) NOT NULL,
  `item_type` enum('project','footer_nav','social') NOT NULL,
  `title` varchar(255) NOT NULL,
  `subtitle` varchar(255) DEFAULT '',
  `description` text DEFAULT NULL,
  `url` varchar(500) NOT NULL DEFAULT '#',
  `image_path` varchar(500) NOT NULL DEFAULT '',
  `sort_order` int(11) NOT NULL DEFAULT 0,
  `is_active` tinyint(1) NOT NULL DEFAULT 1,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `portfolio_page_items`
--

INSERT INTO `portfolio_page_items` (`id`, `item_type`, `title`, `subtitle`, `description`, `url`, `image_path`, `sort_order`, `is_active`, `created_at`) VALUES
(1, 'project', 'Widdizy smart home', 'App Development', 'Widdizy Smart Home App Development is a groundbreaking project that aims to revolutionize the way we interact with our living spaces.', 'portfolio-details.php?id=1', 'assets/images/portfolio/1.jpg', 10, 0, '2026-11-02 09:20:11'),
(2, 'project', 'Jombee web app Figma design', 'UI/UX Design', 'Jombee web app Figma design showcases a meticulously crafted interface aimed at enhancing user engagement and experience.', 'portfolio-details.php?id=2', 'assets/images/portfolio/2.jpg', 20, 0, '2026-11-02 09:20:11'),
(3, 'project', 'Kneew-Show business & data analysis', 'Business Analysis', 'The Kneew-Show business & data analysis project offers a comprehensive solution for analyzing business metrics and data insights.', 'portfolio-details.php?id=3', 'assets/images/portfolio/3.jpg', 30, 0, '2026-11-02 09:20:11'),
(4, 'footer_nav', 'About me', '', NULL, 'about.php', '', 10, 1, '2026-11-02 09:20:11'),
(5, 'footer_nav', 'Resume', '', NULL, 'resume.php', '', 20, 1, '2026-11-02 09:20:11'),
(6, 'footer_nav', 'Portfolio', '', NULL, 'portfolio.php', '', 30, 1, '2026-11-02 09:20:11'),
(7, 'footer_nav', 'Services', '', NULL, 'services.php', '', 40, 1, '2026-11-02 09:20:11'),
(8, 'footer_nav', 'Blog', '', NULL, 'blog.php', '', 50, 1, '2026-11-02 09:20:11'),
(9, 'social', 'Facebook', '', NULL, '#', 'assets/images/icons/facebook.svg', 10, 1, '2026-11-02 09:20:11'),
(10, 'social', 'Linkedin', '', NULL, '#', 'assets/images/icons/linkedin.svg', 20, 1, '2026-11-02 09:20:11'),
(11, 'social', 'X', '', NULL, '#', 'assets/images/icons/x.svg', 30, 1, '2026-11-02 09:20:12'),
(12, 'social', 'Instagram', '', NULL, '#', 'assets/images/icons/instagram.svg', 40, 1, '2026-11-02 09:20:12'),
(13, 'social', 'Github', '', NULL, '#', 'assets/images/icons/github.svg', 50, 1, '2026-11-02 09:20:12'),
(14, 'project', 'Shona Bean Coffee Branding', 'Graphic Design · Branding', 'A concept brand identity for a slow roasted coffee label, covering logo, colour palette, packaging and business cards.', 'portfolio-details.php?slug=shona-bean', 'assets/uploads/portfolio/shona-bean.jpg', 10, 1, '2026-12-08 18:31:15'),
(15, 'project', 'Sur Taranga Music Fest Posters', 'Graphic Design · Poster', 'A concept poster series for a winter music festival, built around rhythm, waves and sound.', 'portfolio-details.php?slug=sur-taranga', 'assets/uploads/portfolio/sur-taranga.jpg', 20, 1, '2026-12-08 18:31:15'),
(16, 'project', 'Neem Skincare Packaging', 'Graphic Design · Packaging', 'A concept packaging design for a herbal skincare range of face wash, serum and cream.', 'portfolio-details.php?slug=neem-skincare', 'assets/uploads/portfolio/neem-skincare.jpg', 30, 1, '2026-12-08 18:31:16'),
(17, 'project', 'GadgetGhor E-commerce Website', 'Web Design · E-commerce', 'A concept online gadget store design with a clear hero offer, product grid and simple cart.', 'portfolio-details.php?slug=gadgetghor', 'assets/uploads/portfolio/gadgetghor.jpg', 40, 1, '2026-12-08 18:31:16'),
(18, 'project', 'CampusDesk Student Dashboard', 'Web Design · Dashboard', 'A concept dashboard design for managing students, courses and attendance from one place.', 'portfolio-details.php?slug=campusdesk', 'assets/uploads/portfolio/campusdesk.jpg', 50, 1, '2026-12-08 18:31:16');

-- --------------------------------------------------------

--
-- Table structure for table `portfolio_page_messages`
--

CREATE TABLE `portfolio_page_messages` (
  `id` int(11) NOT NULL,
  `sender_name` varchar(120) NOT NULL,
  `sender_email` varchar(190) NOT NULL,
  `message` text NOT NULL,
  `is_read` tinyint(1) NOT NULL DEFAULT 0,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `portfolio_page_messages`
--

INSERT INTO `portfolio_page_messages` (`id`, `sender_name`, `sender_email`, `message`, `is_read`, `created_at`) VALUES
(1, 'Tonmoy Singha', 'tonmoysinghacsemu@gmail.com', 'Hello', 0, '2026-12-08 19:40:43');

-- --------------------------------------------------------

--
-- Table structure for table `portfolio_page_settings`
--

CREATE TABLE `portfolio_page_settings` (
  `id` tinyint(4) NOT NULL DEFAULT 1,
  `page_title` varchar(255) NOT NULL DEFAULT 'Md Ismail Hossen - Portfolio',
  `meta_description` text DEFAULT NULL,
  `meta_keywords` text DEFAULT NULL,
  `header_logo` varchar(500) NOT NULL DEFAULT 'assets/images/logos/logo.svg',
  `header_contact_label` varchar(120) NOT NULL DEFAULT 'Get in Touch',
  `footer_title` varchar(255) NOT NULL DEFAULT 'Get in Touch',
  `footer_email` varchar(190) NOT NULL DEFAULT 'ismailmu29179@gmail.com',
  `footer_copyright` varchar(255) NOT NULL DEFAULT '© 2026 Md Ismail Hossen. All Rights Reserved',
  `contact_title` varchar(255) NOT NULL DEFAULT 'Get in touch',
  `contact_description` text DEFAULT NULL,
  `show_header` tinyint(1) NOT NULL DEFAULT 1,
  `show_projects` tinyint(1) NOT NULL DEFAULT 1,
  `show_footer` tinyint(1) NOT NULL DEFAULT 1,
  `show_contact` tinyint(1) NOT NULL DEFAULT 1
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `portfolio_page_settings`
--

INSERT INTO `portfolio_page_settings` (`id`, `page_title`, `meta_description`, `meta_keywords`, `header_logo`, `header_contact_label`, `footer_title`, `footer_email`, `footer_copyright`, `contact_title`, `contact_description`, `show_header`, `show_projects`, `show_footer`, `show_contact`) VALUES
(1, 'Md Ismail Hossen - Personal Portfolio', 'Md Ismail Hossen - Personal Portfolio', 'Md Ismail Hossen, portfolio, CSE student, Metropolitan University, Bangladesh', 'assets/images/logos/logo.svg', 'Get in Touch', 'Get in Touch', 'ismailmu29179@gmail.com', '© 2026 Md Ismail Hossen. All Rights Reserved', 'Get in touch', 'Get in touch with me today to discuss your project or request more information.', 1, 1, 1, 1);

-- --------------------------------------------------------

--
-- Table structure for table `resume_awards`
--

CREATE TABLE `resume_awards` (
  `id` int(11) NOT NULL,
  `year` varchar(50) NOT NULL,
  `title` varchar(255) NOT NULL,
  `image_path` varchar(500) DEFAULT NULL,
  `sort_order` int(11) NOT NULL DEFAULT 0,
  `is_active` tinyint(1) NOT NULL DEFAULT 1
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `resume_awards`
--

INSERT INTO `resume_awards` (`id`, `year`, `title`, `image_path`, `sort_order`, `is_active`) VALUES
(1, '2018', 'Sample award (hidden)', 'assets/images/clients/1.svg', 10, 0);

-- --------------------------------------------------------

--
-- Table structure for table `resume_education`
--

CREATE TABLE `resume_education` (
  `id` int(11) NOT NULL,
  `years` varchar(80) NOT NULL,
  `institution` varchar(255) NOT NULL,
  `qualification` varchar(255) NOT NULL,
  `sort_order` int(11) NOT NULL DEFAULT 0,
  `is_active` tinyint(1) NOT NULL DEFAULT 1
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `resume_education`
--

INSERT INTO `resume_education` (`id`, `years`, `institution`, `qualification`, `sort_order`, `is_active`) VALUES
(1, '2024 - 2027', 'Metropolitan University', 'B.Sc. (Hons) in Computer Science and Engineering', 10, 1),
(2, '2019 - 2021', 'Shahjalal Jameya Islamia Kamil Madrasah', 'Alim', 20, 1),
(3, '2019', 'Shahjalal Jameya Islamia Kamil Madrasah', 'Dakhil', 30, 1);

-- --------------------------------------------------------

--
-- Table structure for table `resume_experience`
--

CREATE TABLE `resume_experience` (
  `id` int(11) NOT NULL,
  `years` varchar(100) NOT NULL,
  `company` varchar(255) NOT NULL,
  `role` varchar(255) NOT NULL,
  `description` text DEFAULT NULL,
  `sort_order` int(11) NOT NULL DEFAULT 0,
  `is_active` tinyint(1) NOT NULL DEFAULT 1
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `resume_experience`
--

INSERT INTO `resume_experience` (`id`, `years`, `company`, `role`, `description`, `sort_order`, `is_active`) VALUES
(1, '2024 - 2026', 'Hult Prize at Metropolitan University', 'Deputy Campus Director', 'Deputy Campus Director (2025 - 2026) and Executive Member (2024 - 2025) at Hult Prize at Metropolitan University.', 10, 1),
(2, '2024 - 2026', 'Metropolitan University CSE Society', 'Student Secretary', 'Student Secretary (2025 - 2026) and Executive Member (2024 - 2025) at Metropolitan University CSE Society.', 20, 1),
(3, '2024 - 2026', 'Metropolitan University Sports Club', 'Office Secretary', 'Office Secretary (2025 - 2026) and Executive Member (2024 - 2025) at Metropolitan University Sports Club.', 30, 1),
(4, '2025 - 2026', 'Metropolitan University Debating Club', 'Assistant Office Secretary', 'Assistant Office Secretary (2025 - 2026) at Metropolitan University Debating Club.', 40, 1),
(5, '2024 - 2026', 'Rover Scout Group Metropolitan University', 'General Secretary, Crew Council', 'General Secretary, Crew Council (2025 - 2026) and Rover Mate (2024 - 2025) at Rover Scout Group Metropolitan University.', 50, 1),
(6, '2026', 'Metropolitan University National Model United Nations', 'Director of Hospitality', 'Director of Hospitality (2026) at Metropolitan University National Model United Nations.', 60, 1);

-- --------------------------------------------------------

--
-- Table structure for table `resume_footer_links`
--

CREATE TABLE `resume_footer_links` (
  `id` int(11) NOT NULL,
  `label` varchar(100) NOT NULL,
  `url` varchar(500) NOT NULL,
  `sort_order` int(11) NOT NULL DEFAULT 0,
  `is_active` tinyint(1) NOT NULL DEFAULT 1
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `resume_footer_links`
--

INSERT INTO `resume_footer_links` (`id`, `label`, `url`, `sort_order`, `is_active`) VALUES
(1, 'About me', 'about.php', 10, 1),
(2, 'Resume', 'resume.php', 20, 1),
(3, 'Portfolio', 'portfolio.php', 30, 1),
(4, 'Services', 'services.php', 40, 1),
(5, 'Blog', 'blog.php', 50, 1);

-- --------------------------------------------------------

--
-- Table structure for table `resume_messages`
--

CREATE TABLE `resume_messages` (
  `id` int(11) NOT NULL,
  `sender_name` varchar(120) NOT NULL,
  `sender_email` varchar(190) NOT NULL,
  `message` text NOT NULL,
  `is_read` tinyint(1) NOT NULL DEFAULT 0,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `resume_settings`
--

CREATE TABLE `resume_settings` (
  `id` tinyint(3) UNSIGNED NOT NULL DEFAULT 1,
  `page_title` varchar(255) NOT NULL,
  `meta_description` text DEFAULT NULL,
  `meta_keywords` text DEFAULT NULL,
  `logo_path` varchar(500) DEFAULT NULL,
  `contact_button` varchar(100) DEFAULT NULL,
  `intro_light` varchar(150) DEFAULT NULL,
  `intro_bold` varchar(150) DEFAULT NULL,
  `intro_description` text DEFAULT NULL,
  `cover_path` varchar(500) DEFAULT NULL,
  `cv_path` varchar(500) DEFAULT NULL,
  `education_kicker` varchar(100) DEFAULT NULL,
  `education_title` varchar(255) DEFAULT NULL,
  `education_note_title` varchar(150) DEFAULT NULL,
  `education_note_text` text DEFAULT NULL,
  `education_image` varchar(500) DEFAULT NULL,
  `experience_title` varchar(255) DEFAULT NULL,
  `awards_title` varchar(255) DEFAULT NULL,
  `footer_light` varchar(150) DEFAULT NULL,
  `footer_bold` varchar(150) DEFAULT NULL,
  `footer_email` varchar(190) DEFAULT NULL,
  `footer_copy` varchar(255) DEFAULT NULL,
  `contact_title` varchar(255) DEFAULT NULL,
  `contact_description` text DEFAULT NULL,
  `show_logo` tinyint(1) NOT NULL DEFAULT 1,
  `show_contact` tinyint(1) NOT NULL DEFAULT 1,
  `show_cover` tinyint(1) NOT NULL DEFAULT 1,
  `show_education` tinyint(1) NOT NULL DEFAULT 1,
  `show_education_note` tinyint(1) NOT NULL DEFAULT 1,
  `show_skills` tinyint(1) NOT NULL DEFAULT 1,
  `show_experience` tinyint(1) NOT NULL DEFAULT 1,
  `show_awards` tinyint(1) NOT NULL DEFAULT 1,
  `show_footer` tinyint(1) NOT NULL DEFAULT 1
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `resume_settings`
--

INSERT INTO `resume_settings` (`id`, `page_title`, `meta_description`, `meta_keywords`, `logo_path`, `contact_button`, `intro_light`, `intro_bold`, `intro_description`, `cover_path`, `cv_path`, `education_kicker`, `education_title`, `education_note_title`, `education_note_text`, `education_image`, `experience_title`, `awards_title`, `footer_light`, `footer_bold`, `footer_email`, `footer_copy`, `contact_title`, `contact_description`, `show_logo`, `show_contact`, `show_cover`, `show_education`, `show_education_note`, `show_skills`, `show_experience`, `show_awards`, `show_footer`) VALUES
(1, 'Md Ismail Hossen - Personal Portfolio', 'Md Ismail Hossen - Personal Portfolio', 'Md Ismail Hossen, portfolio, CSE student, Metropolitan University, Bangladesh', 'assets/images/logos/logo.svg', 'Get in Touch', 'Academic &', 'Leadership', 'Explore my academic background and co-curricular journey. From my studies in Computer Science and Engineering to my leadership roles in university clubs and events, discover the path that has shaped my skills and teamwork.', 'assets/images/hero/resume.jpg', '', 'Education', 'Academic Background', 'B.Sc. in CSE', 'Currently pursuing B.Sc. (Hons) in Computer Science and Engineering at Metropolitan University (2024 - 2027).', 'assets/images/hero/education.jpg', 'Co-Curricular Activities and Skills', 'Awards & Achievements', 'Get', 'in Touch', 'ismailmu29179@gmail.com', '© 2026 Md Ismail Hossen. All Rights Reserved', 'Get in touch', 'Get in touch with me today to discuss your project or request more information.', 1, 1, 1, 1, 1, 1, 1, 0, 1);

-- --------------------------------------------------------

--
-- Table structure for table `resume_skills`
--

CREATE TABLE `resume_skills` (
  `id` int(11) NOT NULL,
  `name` varchar(150) NOT NULL,
  `percent` tinyint(3) UNSIGNED NOT NULL DEFAULT 50,
  `sort_order` int(11) NOT NULL DEFAULT 0,
  `is_active` tinyint(1) NOT NULL DEFAULT 1
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `resume_skills`
--

INSERT INTO `resume_skills` (`id`, `name`, `percent`, `sort_order`, `is_active`) VALUES
(1, 'MS Word (Basic)', 60, 10, 1),
(2, 'Microsoft PowerPoint (Basic)', 60, 20, 1),
(3, 'Microsoft Excel (Basic)', 60, 30, 1),
(4, 'Graphic Design - Poster, Logo, Banner (Basic)', 60, 40, 1);

-- --------------------------------------------------------

--
-- Table structure for table `resume_social`
--

CREATE TABLE `resume_social` (
  `id` int(11) NOT NULL,
  `label` varchar(100) NOT NULL,
  `url` varchar(500) NOT NULL,
  `icon_path` varchar(500) DEFAULT NULL,
  `sort_order` int(11) NOT NULL DEFAULT 0,
  `is_active` tinyint(1) NOT NULL DEFAULT 1
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `resume_social`
--

INSERT INTO `resume_social` (`id`, `label`, `url`, `icon_path`, `sort_order`, `is_active`) VALUES
(1, 'Facebook', '#', 'assets/images/icons/facebook.svg', 10, 1),
(2, 'Linkedin', '#', 'assets/images/icons/linkedin.svg', 20, 1),
(3, 'X', '#', 'assets/images/icons/x.svg', 30, 1),
(4, 'Instagram', '#', 'assets/images/icons/instagram.svg', 40, 1),
(5, 'Github', '#', 'assets/images/icons/github.svg', 50, 1);

-- --------------------------------------------------------

--
-- Table structure for table `svc_faqs`
--

CREATE TABLE `svc_faqs` (
  `id` int(11) NOT NULL,
  `question` text NOT NULL,
  `answer` text NOT NULL,
  `sort_order` int(11) NOT NULL DEFAULT 0,
  `is_active` tinyint(1) NOT NULL DEFAULT 1
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `svc_faqs`
--

INSERT INTO `svc_faqs` (`id`, `question`, `answer`, `sort_order`, `is_active`) VALUES
(1, 'What services do you offer?', 'I offer web design and development, and graphic design such as posters, logos, and banners, to help your project or organization stand out.', 1, 1),
(2, 'How can I request a quote?', 'You can request a quote by filling out the contact form on our website or by emailing us directly at ismailmu29179@gmail.com.', 2, 1),
(3, 'What is your typical project timeline?', 'Project timelines vary based on the scope and complexity of the work, but most projects are completed within 4-8 weeks.', 3, 1),
(4, 'Do you offer post-launch support?', 'Yes, we provide ongoing support and maintenance packages to ensure your website or application remains up-to-date and secure.', 4, 1),
(5, 'Can you help with branding and logo design?', 'Absolutely! Our graphic design team can create a unique and memorable brand identity, including logos, business cards, and other marketing materials.', 5, 1);

-- --------------------------------------------------------

--
-- Table structure for table `svc_links`
--

CREATE TABLE `svc_links` (
  `id` int(11) NOT NULL,
  `label` text NOT NULL,
  `url` text NOT NULL,
  `sort_order` int(11) NOT NULL DEFAULT 0,
  `is_active` tinyint(1) NOT NULL DEFAULT 1
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `svc_links`
--

INSERT INTO `svc_links` (`id`, `label`, `url`, `sort_order`, `is_active`) VALUES
(1, 'About me', 'about.php', 1, 1),
(2, 'Resume', 'resume.php', 2, 1),
(3, 'Portfolio', 'portfolio.php', 3, 1),
(4, 'Services', 'services.php', 4, 1),
(5, 'Blog', 'blog.php', 5, 1);

-- --------------------------------------------------------

--
-- Table structure for table `svc_messages`
--

CREATE TABLE `svc_messages` (
  `id` int(11) NOT NULL,
  `name` varchar(120) NOT NULL,
  `email` varchar(190) NOT NULL,
  `message` text NOT NULL,
  `is_read` tinyint(1) NOT NULL DEFAULT 0,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `svc_plans`
--

CREATE TABLE `svc_plans` (
  `id` int(11) NOT NULL,
  `name` text NOT NULL,
  `price` text NOT NULL,
  `features` text NOT NULL,
  `button_text` text NOT NULL,
  `button_url` text NOT NULL,
  `is_pro` int(11) NOT NULL DEFAULT 0,
  `sort_order` int(11) NOT NULL DEFAULT 0,
  `is_active` tinyint(1) NOT NULL DEFAULT 1
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `svc_plans`
--

INSERT INTO `svc_plans` (`id`, `name`, `price`, `features`, `button_text`, `button_url`, `is_pro`, `sort_order`, `is_active`) VALUES
(1, 'Starter', '$100', '3 pages website\r\nWebsite page animation\r\nDeployment support', 'Choose Plan', '#', 0, 1, 1),
(2, 'Pro', '$1000', '10 pages website\r\nWebsite page animation\r\nDeployment support\r\n1 years of web hosting free\r\n1 month free support', 'Choose Plan', '#', 1, 2, 1),
(3, 'Custom', 'Let’s Talk!', 'Website pages on your request\r\nAwesome website animation\r\nDeployment support\r\n2 years of web hosting free\r\n1 years free support', 'Choose Plan', '#', 0, 3, 1);

-- --------------------------------------------------------

--
-- Table structure for table `svc_services`
--

CREATE TABLE `svc_services` (
  `id` int(11) NOT NULL,
  `title` text NOT NULL,
  `description` text NOT NULL,
  `icon_path` text NOT NULL,
  `image_path` text NOT NULL,
  `sort_order` int(11) NOT NULL DEFAULT 0,
  `is_active` tinyint(1) NOT NULL DEFAULT 1
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `svc_services`
--

INSERT INTO `svc_services` (`id`, `title`, `description`, `icon_path`, `image_path`, `sort_order`, `is_active`) VALUES
(1, 'Graphic Design', 'Basic graphic design work such as posters, logos, and banners for events, clubs, and campaigns.', 'assets/images/icons/design-2.svg', 'assets/images/services/graphics.jpg', 2, 1),
(2, 'Web Design & Development', 'Clean, responsive websites and portfolio sites, including a custom admin panel built with PHP and MySQL so the content is easy to manage.', 'assets/images/icons/code.svg', 'assets/images/services/web.jpg', 1, 1);

-- --------------------------------------------------------

--
-- Table structure for table `svc_settings`
--

CREATE TABLE `svc_settings` (
  `key` varchar(70) NOT NULL,
  `value` text NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `svc_settings`
--

INSERT INTO `svc_settings` (`key`, `value`) VALUES
('copyright', '© 2026 Md Ismail Hossen. All Rights Reserved'),
('email', 'ismailmu29179@gmail.com'),
('faq_heading', 'Frequently'),
('faq_highlight', 'Asked'),
('faq_suffix', 'Questions'),
('footer_heading', 'Get'),
('footer_highlight', 'in'),
('footer_suffix', 'Touch'),
('header_button', 'Get in Touch'),
('heading_first', 'My'),
('heading_light', 'Services'),
('intro_description', 'Discover the services I can help with: web design and development, and graphic design for events, clubs, and organizations.'),
('logo', 'assets/images/logos/logo.svg'),
('meta_description', 'Md Ismail Hossen - Personal Portfolio'),
('meta_keywords', 'Md Ismail Hossen, portfolio, CSE student, Metropolitan University, Bangladesh'),
('modal_description', 'Get in touch with me today to discuss your project or request more information.'),
('modal_heading', 'Get in'),
('modal_highlight', 'touch'),
('page_title', 'Md Ismail Hossen - Personal Portfolio'),
('pricing_heading', 'Flexible & Affordable'),
('pricing_highlight', 'Pricing'),
('pricing_subtitle', 'Pricing'),
('pricing_suffix', 'Plans'),
('show_contact', '1'),
('show_faq', '0'),
('show_footer', '1'),
('show_header', '1'),
('show_pricing', '0'),
('show_services', '1');

-- --------------------------------------------------------

--
-- Table structure for table `svc_socials`
--

CREATE TABLE `svc_socials` (
  `id` int(11) NOT NULL,
  `label` text NOT NULL,
  `url` text NOT NULL,
  `icon_path` text NOT NULL,
  `sort_order` int(11) NOT NULL DEFAULT 0,
  `is_active` tinyint(1) NOT NULL DEFAULT 1
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `svc_socials`
--

INSERT INTO `svc_socials` (`id`, `label`, `url`, `icon_path`, `sort_order`, `is_active`) VALUES
(1, 'Facebook', '#', 'assets/images/icons/facebook.svg', 1, 1),
(2, 'Linkedin', '#', 'assets/images/icons/linkedin.svg', 2, 1),
(3, 'X', '#', 'assets/images/icons/x.svg', 3, 1),
(4, 'Instagram', '#', 'assets/images/icons/instagram.svg', 4, 1),
(5, 'Github', '#', 'assets/images/icons/github.svg', 5, 1);

--
-- Indexes for dumped tables
--

--
-- Indexes for table `about_items`
--
ALTER TABLE `about_items`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_about_type_order` (`item_type`,`is_active`,`sort_order`);

--
-- Indexes for table `about_messages`
--
ALTER TABLE `about_messages`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `about_settings`
--
ALTER TABLE `about_settings`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `admins`
--
ALTER TABLE `admins`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `email` (`email`);

--
-- Indexes for table `blog_detail_blocks`
--
ALTER TABLE `blog_detail_blocks`
  ADD PRIMARY KEY (`id`),
  ADD KEY `post_id` (`post_id`,`sort_order`);

--
-- Indexes for table `blog_detail_settings`
--
ALTER TABLE `blog_detail_settings`
  ADD PRIMARY KEY (`setting_key`);

--
-- Indexes for table `blog_page_links`
--
ALTER TABLE `blog_page_links`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `blog_page_messages`
--
ALTER TABLE `blog_page_messages`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `blog_page_posts`
--
ALTER TABLE `blog_page_posts`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `blog_page_settings`
--
ALTER TABLE `blog_page_settings`
  ADD PRIMARY KEY (`setting_key`);

--
-- Indexes for table `blog_page_social`
--
ALTER TABLE `blog_page_social`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `pd_contact_messages`
--
ALTER TABLE `pd_contact_messages`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `pd_content`
--
ALTER TABLE `pd_content`
  ADD PRIMARY KEY (`id`),
  ADD KEY `project_id` (`project_id`);

--
-- Indexes for table `pd_footer_links`
--
ALTER TABLE `pd_footer_links`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `pd_projects`
--
ALTER TABLE `pd_projects`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `slug` (`slug`);

--
-- Indexes for table `pd_settings`
--
ALTER TABLE `pd_settings`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `pd_social_links`
--
ALTER TABLE `pd_social_links`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `portfolio_home_messages`
--
ALTER TABLE `portfolio_home_messages`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_msg_date` (`created_at`);

--
-- Indexes for table `portfolio_home_nav`
--
ALTER TABLE `portfolio_home_nav`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `nav_key` (`nav_key`);

--
-- Indexes for table `portfolio_home_settings`
--
ALTER TABLE `portfolio_home_settings`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `portfolio_home_social`
--
ALTER TABLE `portfolio_home_social`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `social_key` (`social_key`);

--
-- Indexes for table `portfolio_page_items`
--
ALTER TABLE `portfolio_page_items`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_portfolio_type_status` (`item_type`,`is_active`,`sort_order`);

--
-- Indexes for table `portfolio_page_messages`
--
ALTER TABLE `portfolio_page_messages`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `portfolio_page_settings`
--
ALTER TABLE `portfolio_page_settings`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `resume_awards`
--
ALTER TABLE `resume_awards`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `resume_education`
--
ALTER TABLE `resume_education`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `resume_experience`
--
ALTER TABLE `resume_experience`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `resume_footer_links`
--
ALTER TABLE `resume_footer_links`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `resume_messages`
--
ALTER TABLE `resume_messages`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `resume_settings`
--
ALTER TABLE `resume_settings`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `resume_skills`
--
ALTER TABLE `resume_skills`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `resume_social`
--
ALTER TABLE `resume_social`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `svc_faqs`
--
ALTER TABLE `svc_faqs`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `svc_links`
--
ALTER TABLE `svc_links`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `svc_messages`
--
ALTER TABLE `svc_messages`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `svc_plans`
--
ALTER TABLE `svc_plans`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `svc_services`
--
ALTER TABLE `svc_services`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `svc_settings`
--
ALTER TABLE `svc_settings`
  ADD PRIMARY KEY (`key`);

--
-- Indexes for table `svc_socials`
--
ALTER TABLE `svc_socials`
  ADD PRIMARY KEY (`id`);

--
-- AUTO_INCREMENT for dumped tables
--

--
-- AUTO_INCREMENT for table `about_items`
--
ALTER TABLE `about_items`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=37;

--
-- AUTO_INCREMENT for table `about_messages`
--
ALTER TABLE `about_messages`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

--
-- AUTO_INCREMENT for table `admins`
--
ALTER TABLE `admins`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=3;

--
-- AUTO_INCREMENT for table `blog_detail_blocks`
--
ALTER TABLE `blog_detail_blocks`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=65;

--
-- AUTO_INCREMENT for table `blog_page_links`
--
ALTER TABLE `blog_page_links`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=6;

--
-- AUTO_INCREMENT for table `blog_page_messages`
--
ALTER TABLE `blog_page_messages`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `blog_page_posts`
--
ALTER TABLE `blog_page_posts`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=6;

--
-- AUTO_INCREMENT for table `blog_page_social`
--
ALTER TABLE `blog_page_social`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=6;

--
-- AUTO_INCREMENT for table `pd_contact_messages`
--
ALTER TABLE `pd_contact_messages`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

--
-- AUTO_INCREMENT for table `pd_content`
--
ALTER TABLE `pd_content`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=34;

--
-- AUTO_INCREMENT for table `pd_footer_links`
--
ALTER TABLE `pd_footer_links`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=6;

--
-- AUTO_INCREMENT for table `pd_projects`
--
ALTER TABLE `pd_projects`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=7;

--
-- AUTO_INCREMENT for table `pd_social_links`
--
ALTER TABLE `pd_social_links`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=6;

--
-- AUTO_INCREMENT for table `portfolio_home_messages`
--
ALTER TABLE `portfolio_home_messages`
  MODIFY `id` bigint(20) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

--
-- AUTO_INCREMENT for table `portfolio_page_items`
--
ALTER TABLE `portfolio_page_items`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=19;

--
-- AUTO_INCREMENT for table `portfolio_page_messages`
--
ALTER TABLE `portfolio_page_messages`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

--
-- AUTO_INCREMENT for table `resume_awards`
--
ALTER TABLE `resume_awards`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=6;

--
-- AUTO_INCREMENT for table `resume_education`
--
ALTER TABLE `resume_education`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=5;

--
-- AUTO_INCREMENT for table `resume_experience`
--
ALTER TABLE `resume_experience`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=7;

--
-- AUTO_INCREMENT for table `resume_footer_links`
--
ALTER TABLE `resume_footer_links`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=6;

--
-- AUTO_INCREMENT for table `resume_messages`
--
ALTER TABLE `resume_messages`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `resume_skills`
--
ALTER TABLE `resume_skills`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=6;

--
-- AUTO_INCREMENT for table `resume_social`
--
ALTER TABLE `resume_social`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=6;

--
-- AUTO_INCREMENT for table `svc_faqs`
--
ALTER TABLE `svc_faqs`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=6;

--
-- AUTO_INCREMENT for table `svc_links`
--
ALTER TABLE `svc_links`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=6;

--
-- AUTO_INCREMENT for table `svc_messages`
--
ALTER TABLE `svc_messages`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `svc_plans`
--
ALTER TABLE `svc_plans`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=4;

--
-- AUTO_INCREMENT for table `svc_services`
--
ALTER TABLE `svc_services`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=4;

--
-- AUTO_INCREMENT for table `svc_socials`
--
ALTER TABLE `svc_socials`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=6;

--
-- Constraints for dumped tables
--

--
-- Constraints for table `blog_detail_blocks`
--
ALTER TABLE `blog_detail_blocks`
  ADD CONSTRAINT `blog_detail_blocks_ibfk_1` FOREIGN KEY (`post_id`) REFERENCES `blog_page_posts` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `pd_content`
--
ALTER TABLE `pd_content`
  ADD CONSTRAINT `pd_content_ibfk_1` FOREIGN KEY (`project_id`) REFERENCES `pd_projects` (`id`) ON DELETE CASCADE;
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
